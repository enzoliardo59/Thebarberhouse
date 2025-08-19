<?php
// api.php (servizi + barbieri con aggiunta/eliminazione)
header("Content-Type: application/json; charset=UTF-8");
require_once "config.php";

$input = json_decode(file_get_contents("php://input"), true) ?: $_POST;
$action = $input['action'] ?? '';

function resp($arr) {
  echo json_encode($arr);
  exit;
}

switch ($action) {
  case 'register':
    $nome = trim($input['nome'] ?? '');
    $email = trim(strtolower($input['email'] ?? ''));
    $password = $input['password'] ?? '';
    if (!$nome || !$email || !$password) resp(['success'=>false,'error'=>'Campi mancanti']);
    $stmt = $GLOBALS['conn']->prepare("SELECT id FROM utenti WHERE email = ?");
    $stmt->bind_param("s",$email);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res->num_rows > 0) resp(['success'=>false,'error'=>'Email già registrata']);
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $GLOBALS['conn']->prepare("INSERT INTO utenti (nome,email,password) VALUES (?,?,?)");
    $stmt->bind_param("sss",$nome,$email,$hash);
    $stmt->execute();
    $id = $stmt->insert_id;
    resp(['success'=>true,'user'=>['id'=>$id,'nome'=>$nome,'email'=>$email]]);
    break;

  case 'login':
    $email = trim($input['email'] ?? '');
    $password = $input['password'] ?? '';
    if (!$email || !$password) resp(['success'=>false,'error'=>'Campi mancanti']);
    $stmt = $conn->prepare("SELECT id,nome,email,password FROM utenti WHERE email = ? OR nome = ?");
    $stmt->bind_param("ss",$email,$email);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res->num_rows === 0) resp(['success'=>false,'error'=>'Utente non trovato']);
    $u = $res->fetch_assoc();
    if (!password_verify($password, $u['password'])) resp(['success'=>false,'error'=>'Password errata']);
    resp(['success'=>true,'user'=>['id'=>$u['id'],'nome'=>$u['nome'],'email'=>$u['email']]]);
    break;

  /* ===== Barbieri ===== */
  case 'lista_barbieri':
    $res = $conn->query("SELECT id,nome FROM barbieri ORDER BY nome");
    $barbieri = [];
    while ($r = $res->fetch_assoc()) $barbieri[] = $r;
    resp(['success'=>true,'barbieri'=>$barbieri]);
    break;

  case 'aggiungi_barbiere':
    $nome = trim($input['nome'] ?? '');
    $email = $input['email'] ?? null;
    $tel = $input['telefono'] ?? null;
    if (!$nome) resp(['success'=>false,'error'=>'Nome mancante']);
    $stmt = $conn->prepare("INSERT INTO barbieri (nome,email,telefono) VALUES (?,?,?)");
    $stmt->bind_param("sss",$nome,$email,$tel);
    $stmt->execute();
    resp(['success'=>true,'id'=>$stmt->insert_id]);
    break;

  case 'elimina_barbiere':
    $id = intval($input['id'] ?? 0);
    if (!$id) resp(['success'=>false,'error'=>'ID mancante']);
    // Nota: con FK ON DELETE CASCADE verranno cancellate anche le sue prenotazioni
    $stmt = $conn->prepare("DELETE FROM barbieri WHERE id = ?");
    $stmt->bind_param("i",$id);
    $stmt->execute();
    resp(['success'=>true]);
    break;

  /* ===== Prenotazioni ===== */
  case 'prenotazioni_giorno':
    $data = $input['data'] ?? '';
    if (!$data) resp(['success'=>false,'error'=>'data mancante']);
    $stmt = $conn->prepare("SELECT p.orario, p.servizio, b.nome AS barbiere, b.id AS barbiere_id, u.nome, u.email 
                            FROM prenotazioni p 
                            JOIN utenti u ON p.user_id = u.id 
                            JOIN barbieri b ON p.barbiere_id = b.id
                            WHERE p.data_prenotazione = ? 
                            ORDER BY p.orario, b.nome");
    $stmt->bind_param("s",$data);
    $stmt->execute();
    $res = $stmt->get_result();
    $pren = [];
    while ($r = $res->fetch_assoc()) $pren[] = $r;
    resp(['success'=>true,'data'=>$data,'prenotazioni'=>$pren]);
    break;

  case 'prenota':
    $user_id = intval($input['user_id'] ?? 0);
    $data = $input['data'] ?? '';
    $orario = $input['orario'] ?? '';
    $servizio = trim($input['servizio'] ?? '');
    $barbiere_id = intval($input['barbiere_id'] ?? 0);

    if (!$user_id || !$data || !$orario || !$servizio || !$barbiere_id) {
      resp(['success'=>false,'error'=>'parametri mancanti']);
    }

    // 1) limite per barbiere: 1 cliente per slot
    $stmt = $conn->prepare("SELECT COUNT(*) AS cnt FROM prenotazioni WHERE data_prenotazione = ? AND orario = ? AND barbiere_id = ?");
    $stmt->bind_param("ssi",$data,$orario,$barbiere_id);
    $stmt->execute();
    $cnt_barbiere = $stmt->get_result()->fetch_assoc()['cnt'] ?? 0;
    if ($cnt_barbiere >= 1) resp(['success'=>false,'error'=>'Questo barbiere è già occupato a quell'orario']);

    // 2) limite globale negozio: max 2 clienti per ogni orario
    $stmt = $conn->prepare("SELECT COUNT(*) AS cnt FROM prenotazioni WHERE data_prenotazione = ? AND orario = ?");
    $stmt->bind_param("ss",$data,$orario);
    $stmt->execute();
    $cnt_globale = $stmt->get_result()->fetch_assoc()['cnt'] ?? 0;
    if ($cnt_globale >= 2) resp(['success'=>false,'error'=>'Questo orario è già al completo (2 clienti max)']);

    // Inserimento
    $stmt = $conn->prepare("INSERT INTO prenotazioni (user_id, data_prenotazione, orario, servizio, barbiere_id) VALUES (?,?,?,?,?)");
    $stmt->bind_param("isssi",$user_id,$data,$orario,$servizio,$barbiere_id);
    try {
      $stmt->execute();
      resp(['success'=>true]);
    } catch(Exception $e) {
      resp(['success'=>false,'error'=>'Errore DB: '.$e->getMessage()]);
    }
    break;

  case 'mie_prenotazioni':
    $user_id = intval($input['user_id'] ?? 0);
    if (!$user_id) resp(['success'=>false,'error'=>'user_id mancante']);
    $stmt = $conn->prepare("SELECT p.data_prenotazione AS data, p.orario, p.servizio, b.nome AS barbiere 
                            FROM prenotazioni p 
                            JOIN barbieri b ON p.barbiere_id = b.id
                            WHERE p.user_id = ? 
                            ORDER BY p.data_prenotazione, p.orario");
    $stmt->bind_param("i",$user_id);
    $stmt->execute();
    $res = $stmt->get_result();
    $pren = [];
    while ($r = $res->fetch_assoc()) $pren[] = $r;
    resp(['success'=>true,'prenotazioni'=>$pren]);
    break;

  case 'cancella':
    $data = $input['data'] ?? '';
    $orario = $input['orario'] ?? '';
    $barbiere_id = intval($input['barbiere_id'] ?? 0);
    if (!$data || !$orario || !$barbiere_id) resp(['success'=>false,'error'=>'parametri mancanti']);
    $stmt = $conn->prepare("DELETE FROM prenotazioni WHERE data_prenotazione = ? AND orario = ? AND barbiere_id = ? LIMIT 1");
    $stmt->bind_param("ssi",$data,$orario,$barbiere_id);
    $stmt->execute();
    resp(['success'=>true]);
    break;

  default:
    resp(['success'=>false,'error'=>'Azione non valida']);
}
?>