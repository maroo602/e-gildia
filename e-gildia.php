<?php
error_reporting(0);
header('Content-Type: text/html; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (isset($input['action'])) {
        $db = new mysqli('localhost', 'root', '', 'e_gildia');
        $db->set_charset("utf8mb4");
        
        if ($db->connect_error) {
            echo json_encode(['error' => 'Błąd połączenia z bazą: ' . $db->connect_error]);
            exit;
        }

        $action = $input['action'];

        if ($action === 'fetch_data') {
            $data = [
                'uzytkownicy' => $db->query("SELECT * FROM uzytkownicy")->fetch_all(MYSQLI_ASSOC),
                'gildie' => $db->query("SELECT * FROM gildie")->fetch_all(MYSQLI_ASSOC),
                'czlonkowie_gildii' => $db->query("SELECT * FROM czlonkowie_gildii")->fetch_all(MYSQLI_ASSOC),
                'zadania' => $db->query("SELECT * FROM zadania")->fetch_all(MYSQLI_ASSOC),
                'przypisanie_zadan' => $db->query("SELECT * FROM przypisanie_zadan")->fetch_all(MYSQLI_ASSOC)
            ];
            echo json_encode(['success' => true, 'data' => $data]);
        }
        elseif ($action === 'register') {
            $stmt = $db->prepare("INSERT INTO uzytkownicy (nazwa_uzytkownika, email, haslo_hash) VALUES (?, ?, ?)");
            $stmt->bind_param("sss", $input['username'], $input['email'], $input['password']);
            $stmt->execute();
            $id_uzytkownika = $db->insert_id;
            echo json_encode(['success' => true, 'id_uzytkownika' => $id_uzytkownika]);
        }
        elseif ($action === 'create_guild') {
            $db->begin_transaction();
            $stmt = $db->prepare("INSERT INTO gildie (nazwa, opis) VALUES (?, ?)");
            $stmt->bind_param("ss", $input['nazwa'], $input['opis']);
            $stmt->execute();
            $id_gildii = $db->insert_id;
            
            $stmt2 = $db->prepare("INSERT INTO czlonkowie_gildii (id_uzytkownika, id_gildii, rola, klasa_postaci, wirtualna_waluta) VALUES (?, ?, 'MISTRZ_GRY', ?, 100)");
            $stmt2->bind_param("iis", $input['id_uzytkownika'], $id_gildii, $input['klasa_postaci']);
            $stmt2->execute();
            $db->commit();
            
            echo json_encode(['success' => true, 'id_gildii' => $id_gildii]);
        }
        elseif ($action === 'join_guild') {
            $stmt = $db->prepare("INSERT INTO czlonkowie_gildii (id_uzytkownika, id_gildii, rola, klasa_postaci, wirtualna_waluta) VALUES (?, ?, ?, ?, 50)");
            $stmt->bind_param("iiss", $input['id_uzytkownika'], $input['id_gildii'], $input['rola'], $input['klasa_postaci']);
            $stmt->execute();
            echo json_encode(['success' => true]);
        }
        elseif ($action === 'update_role') {
            $stmt = $db->prepare("UPDATE czlonkowie_gildii SET rola = ? WHERE id_czlonka = ?");
            $stmt->bind_param("si", $input['rola'], $input['id_czlonka']);
            $stmt->execute();
            echo json_encode(['success' => true]);
        }
        elseif ($action === 'remove_member') {
            $id_czlonka = (int)$input['id_czlonka'];
            $db->query("DELETE FROM przypisanie_zadan WHERE id_czlonka = $id_czlonka");
            $db->query("DELETE FROM czlonkowie_gildii WHERE id_czlonka = $id_czlonka");
            echo json_encode(['success' => true]);
        }
        elseif ($action === 'create_task') {
            $db->begin_transaction();
            $stmt = $db->prepare("INSERT INTO zadania (id_gildii, utworzone_przez, tytul, opis_podstawowy, opis_fabularny_ai, nagroda_xp, nagroda_waluta, theme) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("iisssiis", $input['id_gildii'], $input['utworzone_przez'], $input['tytul'], $input['opis'], $input['opis_ai'], $input['xp'], $input['gold'], $input['theme']);
            $stmt->execute();
            $task_id = $db->insert_id;
            
            $stmt2 = $db->prepare("INSERT INTO przypisanie_zadan (id_czlonka, id_zadania, czynnosc) VALUES (?, ?, ?)");
            foreach($input['assignments'] as $a) {
                $czynnosc = empty(trim($a['czynnosc'])) ? 'Wykonywanie zadania' : trim($a['czynnosc']);
                $stmt2->bind_param("iis", $a['id_czlonka'], $task_id, $czynnosc);
                $stmt2->execute();
            }
            $db->commit();
            echo json_encode(['success' => true]);
        }
        elseif ($action === 'edit_task') {
            $db->begin_transaction();
            $stmt = $db->prepare("UPDATE zadania SET tytul = ?, opis_podstawowy = ?, nagroda_xp = ?, nagroda_waluta = ? WHERE id_zadania = ?");
            $stmt->bind_param("ssiii", $input['tytul'], $input['opis'], $input['xp'], $input['gold'], $input['id_zadania']);
            $stmt->execute();
            
            if (isset($input['assignments'])) {
                $existing_query = $db->query("SELECT id_czlonka FROM przypisanie_zadan WHERE id_zadania = " . (int)$input['id_zadania']);
                $existing_ids = [];
                while ($row = $existing_query->fetch_assoc()) {
                    $existing_ids[] = $row['id_czlonka'];
                }
                
                $new_ids = array_map(function($a) { return $a['id_czlonka']; }, $input['assignments']);
                $to_delete = array_diff($existing_ids, $new_ids);
                
                if (!empty($to_delete)) {
                    $db->query("DELETE FROM przypisanie_zadan WHERE id_zadania = " . (int)$input['id_zadania'] . " AND id_czlonka IN (" . implode(',', $to_delete) . ")");
                }
                
                $stmt2 = $db->prepare("INSERT INTO przypisanie_zadan (id_czlonka, id_zadania, czynnosc, status_zad) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE czynnosc = VALUES(czynnosc)");
                foreach($input['assignments'] as $a) {
                    $czynnosc = empty(trim($a['czynnosc'])) ? 'Wykonywanie zadania' : trim($a['czynnosc']);
                    $status = $a['status_zad'] ?? 'DO_ZROBIENIA';
                    $stmt2->bind_param("iiss", $a['id_czlonka'], $input['id_zadania'], $czynnosc, $status);
                    $stmt2->execute();
                }
            } else {
                 $db->query("DELETE FROM przypisanie_zadan WHERE id_zadania = " . (int)$input['id_zadania']);
            }
            $db->commit();
            echo json_encode(['success' => true]);
        }
        elseif ($action === 'update_subtask') {
            $stmt = $db->prepare("UPDATE przypisanie_zadan SET status_zad = ? WHERE id_czlonka = ? AND id_zadania = ?");
            $stmt->bind_param("sii", $input['status_zad'], $input['id_czlonka'], $input['id_zadania']);
            $stmt->execute();
            echo json_encode(['success' => true]);
        }
        elseif ($action === 'update_task_status') {
            $stmt = $db->prepare("UPDATE zadania SET status = ? WHERE id_zadania = ?");
            $stmt->bind_param("si", $input['status'], $input['id_zadania']);
            $stmt->execute();
            echo json_encode(['success' => true]);
        }
        elseif ($action === 'complete_task') {
            $id_zadania = (int)$input['id_zadania'];
            $db->begin_transaction();
            $db->query("UPDATE zadania SET status = 'ZAKONCZONE' WHERE id_zadania = $id_zadania");
            $db->query("UPDATE przypisanie_zadan SET status_zad = 'ZAKONCZONE' WHERE id_zadania = $id_zadania");
            
            $res = $db->query("SELECT nagroda_xp, nagroda_waluta FROM zadania WHERE id_zadania = $id_zadania");
            if ($task = $res->fetch_assoc()) {
                $xp = (int)$task['nagroda_xp'];
                $gold = (int)$task['nagroda_waluta'];
                
                $assigned = $db->query("SELECT id_czlonka FROM przypisanie_zadan WHERE id_zadania = $id_zadania");
                while ($row = $assigned->fetch_assoc()) {
                    $id_czlonka = (int)$row['id_czlonka'];
                    $db->query("UPDATE czlonkowie_gildii SET punkty_xp = punkty_xp + $xp, wirtualna_waluta = wirtualna_waluta + $gold WHERE id_czlonka = $id_czlonka");
                }
            }
            $db->commit();
            echo json_encode(['success' => true]);
        }
        elseif ($action === 'buy_reward') {
            $id_czlonka = (int)$input['id_czlonka'];
            $koszt = (int)$input['koszt'];
            $cel = $input['cel'];
            $typ = $input['typ'];
            $wartosc = $input['wartosc'];
            $id_nagrody = (int)$input['id_nagrody'];
            $is_owned = $input['is_owned'];

            if (!$is_owned) {
                $db->query("UPDATE czlonkowie_gildii SET wirtualna_waluta = wirtualna_waluta - $koszt WHERE id_czlonka = $id_czlonka");
                
                $res = $db->query("SELECT zakupione_nagrody FROM czlonkowie_gildii WHERE id_czlonka = $id_czlonka");
                if ($row = $res->fetch_assoc()) {
                    $owned = $row['zakupione_nagrody'] ? json_decode($row['zakupione_nagrody'], true) : [];
                    if (!in_array($id_nagrody, $owned)) {
                        $owned[] = $id_nagrody;
                        $owned_json = json_encode($owned);
                        $stmt = $db->prepare("UPDATE czlonkowie_gildii SET zakupione_nagrody = ? WHERE id_czlonka = ?");
                        $stmt->bind_param("si", $owned_json, $id_czlonka);
                        $stmt->execute();
                    }
                }
            }

            if ($cel === 'GILDIA') {
                $id_gildii = (int)$input['id_gildii'];
                $col = ($typ === 'gildia_avatar') ? 'avatar_gildii' : 'tlo_szablonu';
                $stmt = $db->prepare("UPDATE gildie SET $col = ? WHERE id_gildii = ?");
                $stmt->bind_param("si", $wartosc, $id_gildii);
                $stmt->execute();
            } else {
                $col = '';
                if ($typ === 'kolor') $col = 'kolor_nicku';
                if ($typ === 'avatar') $col = 'avatar_ikona';
                if ($typ === 'ramka') $col = 'ramka_profilu';
                if ($typ === 'tytul') $col = 'tytul_kosmetyczny';
                
                if ($col) {
                    $stmt = $db->prepare("UPDATE czlonkowie_gildii SET $col = ? WHERE id_czlonka = ?");
                    $stmt->bind_param("si", $wartosc, $id_czlonka);
                    $stmt->execute();
                }
            }
            echo json_encode(['success' => true]);
        }

        $db->close();
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>e-Gildia - System Zarządzania Zadaniami</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script crossorigin src="https://unpkg.com/react@18/umd/react.production.min.js"></script>
    <script crossorigin src="https://unpkg.com/react-dom@18/umd/react-dom.production.min.js"></script>
    <script src="https://unpkg.com/@babel/standalone/babel.min.js"></script>
</head>
<body class="bg-gray-100 text-gray-900 antialiased min-h-screen">
    <div id="root"></div>

    <script type="text/babel">
        const { useState, useMemo, useEffect } = React;

        const Shield = (props) => <svg {...props} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>;
        const Sword = (props) => <svg {...props} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round"><polyline points="14.5 17.5 3 6 3 3 6 3 17.5 14.5"/><line x1="13" x2="19" y1="19" y2="13"/><line x1="16" x2="20" y1="16" y2="20"/><line x1="19" x2="21" y1="21" y2="19"/></svg>;
        const Trophy = (props) => <svg {...props} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round"><path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6"/><path d="M18 9h1.5a2.5 2.5 0 0 0 0-5H18"/><path d="M4 22h16"/><path d="M10 14.66V17c0 .55-.47.98-.97 1.21C7.85 18.75 7 20.24 7 22"/><path d="M14 14.66V17c0 .55.47.98.97 1.21C16.15 18.75 17 20.24 17 22"/><path d="M18 2H6v7a6 6 0 0 0 12 0V2Z"/></svg>;
        const Coins = (props) => <svg {...props} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round"><circle cx="8" cy="8" r="6"/><path d="M18.09 10.37A6 6 0 1 1 10.34 18"/><path d="M7 6h1v4"/><path d="m16.71 13.88.7.71-2.82 2.82"/></svg>;
        const Users = (props) => <svg {...props} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>;
        const Plus = (props) => <svg {...props} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round"><path d="M5 12h14"/><path d="M12 5v14"/></svg>;
        const AlertCircle = (props) => <svg {...props} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" x2="12" y1="8" y2="12"/><line x1="12" x2="12.01" y1="16" y2="16"/></svg>;
        const LogOut = (props) => <svg {...props} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" x2="9" y1="12" y2="12"/></svg>;
        const User = (props) => <svg {...props} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>;
        const Wand2 = (props) => <svg {...props} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round"><path d="m21.64 3.64-1.28-1.28a1.21 1.21 0 0 0-1.72 0L2.36 18.64a1.21 1.21 0 0 0 0 1.72l1.28 1.28a1.2 1.2 0 0 0 1.72 0L21.64 5.36a1.2 1.2 0 0 0 0-1.72Z"/><path d="m14 7 3 3"/><path d="M5 6v4"/><path d="M19 14v4"/><path d="M10 2v2"/><path d="M7 8H3"/><path d="M21 16h-4"/><path d="M11 3H9"/></svg>;
        const Crown = (props) => <svg {...props} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round"><path d="m2 4 3 12h14l3-12-6 7-4-7-4 7-6-7zm3 16h14"/></svg>;
        const Trash2 = (props) => <svg {...props} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round"><path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/><line x1="10" x2="10" y1="11" y2="17"/><line x1="14" x2="14" y1="11" y2="17"/></svg>;
        const Check = (props) => <svg {...props} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round"><polyline points="20 6 9 17 4 12"/></svg>;
        const Rocket = (props) => <svg {...props} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round"><path d="M4.5 16.5c-1.5 1.26-2 5-2 5s3.74-.5 5-2c.71-.84.7-2.13-.09-2.91a2.18 2.18 0 0 0-2.91-.09z"/><path d="m12 15-3-3a22 22 0 0 1 2-3.95A12.88 12.88 0 0 1 22 2c0 2.72-.78 7.5-6 11a22.35 22.35 0 0 1-4 2z"/><path d="M9 12H4s.55-3.03 2-4c1.62-1.08 5 0 5 0"/><path d="M12 15v5s3.03-.55 4-2c1.08-1.62 0-5 0-5"/></svg>;
        const Pencil = (props) => <svg {...props} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round"><path d="M17 3a2.828 2.828 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5L17 3z"/></svg>;

        const FANTASY_CLASSES = ['Rycerz Kodu (Backend)', 'Mag Frontendu (UI)', 'Łowca Bugów (QA)', 'Paladyn Danych (DB)'];
        const CYBERPUNK_CLASSES = ['Netrunner (Backend)', 'Cyber-Tkacz (UI)', 'Cyber-Łowca Bugów (QA)', 'Architekt Sieci (DB)'];

        const REWARDS_CATALOG = [
          { id_nagrody: 1, motyw: 'FANTASY', cel: 'GRACZ', nazwa: 'Złoty Nick', kategoria: 'Kolor Nicku', typ: 'kolor', wartosc: 'text-amber-500 font-extrabold', koszt: 40, opis: 'Wyróżnia Twój nick złotym kolorem.' },
          { id_nagrody: 3, motyw: 'FANTASY', cel: 'GRACZ', nazwa: 'Awatar: Korona', kategoria: 'Awatar', typ: 'avatar', wartosc: 'crown', koszt: 60, opis: 'Ikona korony przy profilu.' },
          { id_nagrody: 4, motyw: 'FANTASY', cel: 'GRACZ', nazwa: 'Awatar: Miecz', kategoria: 'Awatar', typ: 'avatar', wartosc: 'sword', koszt: 50, opis: 'Ikona ostrza przy profilu.' },
          { id_nagrody: 7, motyw: 'FANTASY', cel: 'GILDIA', nazwa: 'Herb Gildii: Korona Królewska', kategoria: 'Awatar Gildii', typ: 'gildia_avatar', wartosc: 'crown', koszt: 80, opis: 'Zmienia ikonę gildii na koronę.' },
          { id_nagrody: 10, motyw: 'FANTASY', cel: 'GILDIA', nazwa: 'Tło Gildii: Królewski Pergamin', kategoria: 'Tło Szablonu', typ: 'gildia_tlo', wartosc: 'bg-gradient-to-br from-amber-50 via-orange-50 to-yellow-100 text-stone-900', koszt: 100, opis: 'Zmienia tło na ciepły pergamin.' },
          { id_nagrody: 13, motyw: 'FANTASY', cel: 'GILDIA', nazwa: 'Tło Gildii: Szmaragdowa Twierdza', kategoria: 'Tło Szablonu', typ: 'gildia_tlo', wartosc: 'bg-gradient-to-br from-emerald-50 via-teal-50 to-cyan-100 text-teal-950', koszt: 100, opis: 'Zmienia tło na szmaragdowy motyw.' },
          
          { id_nagrody: 2, motyw: 'CYBERPUNK', cel: 'GRACZ', nazwa: 'Neonowy Nick', kategoria: 'Kolor Nicku', typ: 'kolor', wartosc: 'text-cyan-500 font-extrabold', koszt: 40, opis: 'Jasnoniebieski kolor nicku.' },
          { id_nagrody: 5, motyw: 'CYBERPUNK', cel: 'GRACZ', nazwa: 'Awatar: Rakieta', kategoria: 'Awatar', typ: 'avatar', wartosc: 'rocket', koszt: 50, opis: 'Ikona rakiety przy profilu.' },
          { id_nagrody: 9, motyw: 'CYBERPUNK', cel: 'GILDIA', nazwa: 'Herb Gildii: Statek', kategoria: 'Awatar Gildii', typ: 'gildia_avatar', wartosc: 'rocket', koszt: 80, opis: 'Zmienia ikonę gildii na statek.' },
          { id_nagrody: 11, motyw: 'CYBERPUNK', cel: 'GILDIA', nazwa: 'Tło Gildii: Mgławica', kategoria: 'Tło Szablonu', typ: 'gildia_tlo', wartosc: 'bg-gradient-to-br from-slate-900 via-indigo-950 to-cyan-950 text-cyan-50', koszt: 100, opis: 'Zmienia tło na mroczny gradient.' },
        ];

        const STATUS_COLUMNS = [
          { id: 'DO_ZROBIENIA', label: 'Do Zrobienia' },
          { id: 'W_TRAKCIE', label: 'W Trakcie' },
          { id: 'DO_WERYFIKACJI', label: 'Do Weryfikacji' },
          { id: 'ZAKONCZONE', label: 'Zakończone' }
        ];

        function App() {
          const [uzytkownicy, setUzytkownicy] = useState([]);
          const [gildie, setGildie] = useState([]);
          const [czlonkowieGildii, setCzlonkowieGildii] = useState([]);
          const [zadania, setZadania] = useState([]);
          const [przypisanieZadan, setPrzypisanieZadan] = useState([]);

          const [currentUserId, setCurrentUserId] = useState(null);
          const [currentGuildId, setCurrentGuildId] = useState(null);
          const [activeTab, setActiveTab] = useState('kanban');
          const [globalTheme, setGlobalTheme] = useState('DEFAULT');

          const [authMode, setAuthMode] = useState('login');
          const [authEmail, setAuthEmail] = useState('');
          const [authPassword, setAuthPassword] = useState('');
          const [authUsername, setAuthUsername] = useState('');
          const [authRole, setAuthRole] = useState('GRACZ');
          const [authClassFantasy, setAuthClassFantasy] = useState(FANTASY_CLASSES[0]);
          const [authClassSciFi, setAuthClassSciFi] = useState(CYBERPUNK_CLASSES[0]);

          const [notifications, setNotifications] = useState([]);
          
          const [isNewTaskModalOpen, setIsNewTaskModalOpen] = useState(false);
          const [newTaskTitle, setNewTaskTitle] = useState('');
          const [newTaskBasicDesc, setNewTaskBasicDesc] = useState('');
          const [newTaskAiDesc, setNewTaskAiDesc] = useState('');
          const [narrativeTheme, setNarrativeTheme] = useState('FANTASY');
          const [newTaskXp, setNewTaskXp] = useState(100);
          const [newTaskGold, setNewTaskGold] = useState(50);
          const [newTaskAssignments, setNewTaskAssignments] = useState([]);
          const [isGeneratingAi, setIsGeneratingAi] = useState(false);

          const [isEditTaskModalOpen, setIsEditTaskModalOpen] = useState(false);
          const [editingTaskId, setEditingTaskId] = useState(null);
          const [editTaskTitle, setEditTaskTitle] = useState('');
          const [editTaskBasicDesc, setEditTaskBasicDesc] = useState('');
          const [editTaskXp, setEditTaskXp] = useState(100);
          const [editTaskGold, setEditTaskGold] = useState(50);
          const [editTaskAssignments, setEditTaskAssignments] = useState([]);

          const [draggedTaskId, setDraggedTaskId] = useState(null);
          const [newGuildName, setNewGuildName] = useState('');
          const [newGuildDesc, setNewGuildDesc] = useState('');

          const apiCall = async (payload) => {
            try {
              const res = await fetch('', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
              });
              return await res.json();
            } catch (err) {
              console.error(err);
              return null;
            }
          };

          const fetchData = async () => {
            const res = await apiCall({ action: 'fetch_data' });
            if (res?.success) {
              setUzytkownicy(res.data.uzytkownicy || []);
              setGildie(res.data.gildie || []);
              setCzlonkowieGildii(res.data.czlonkowie_gildii || []);
              setZadania(res.data.zadania || []);
              setPrzypisanieZadan(res.data.przypisanie_zadan || []);
            }
          };

          useEffect(() => {
            fetchData();
          }, []);

          const notify = (title, message, variant = 'info') => {
            const id = Date.now();
            setNotifications((prev) => [{ id, title, message, variant }, ...prev.slice(0, 2)]);
            setTimeout(() => setNotifications((prev) => prev.filter((n) => n.id !== id)), 4000);
          };

          const getLevel = (xp) => Math.floor((Number(xp) || 0) / 100) + 1;
          const getProgress = (xp) => (Number(xp) || 0) % 100;

          const renderIcon = (name, size = 'w-4 h-4') => {
            switch (name) {
              case 'crown': return <Crown className={`${size} text-amber-500`} />;
              case 'sword': return <Sword className={`${size} text-rose-500`} />;
              case 'wand': return <Wand2 className={`${size} text-purple-500`} />;
              case 'rocket': return <Rocket className={`${size} text-cyan-500`} />;
              case 'shield': return <Shield className={`${size} text-blue-600`} />;
              default: return <User className={`${size} opacity-70`} />;
            }
          };

          const currentUser = useMemo(() => uzytkownicy.find((u) => Number(u.id_uzytkownika) === Number(currentUserId)), [uzytkownicy, currentUserId]);
          const currentGuild = useMemo(() => gildie.find((g) => Number(g.id_gildii) === Number(currentGuildId)), [gildie, currentGuildId]);
          
          const guildMembers = useMemo(() =>
            czlonkowieGildii
              .filter((m) => Number(m.id_gildii) === Number(currentGuildId))
              .map((m) => ({ ...m, user: uzytkownicy.find((u) => Number(u.id_uzytkownika) === Number(m.id_uzytkownika)) })),
            [czlonkowieGildii, currentGuildId, uzytkownicy]
          );
          
          const currentMember = useMemo(() => guildMembers.find((m) => Number(m.id_uzytkownika) === Number(currentUserId)), [guildMembers, currentUserId]);
          const isGameMaster = currentMember?.rola === 'MISTRZ_GRY';
          const guildTasks = useMemo(() => zadania.filter((t) => Number(t.id_gildii) === Number(currentGuildId)), [zadania, currentGuildId]);

          const purchasedRewardIds = useMemo(() => {
            if (!currentMember || !currentMember.zakupione_nagrody) return [];
            try { return JSON.parse(currentMember.zakupione_nagrody); } 
            catch(e) { return []; }
          }, [currentMember]);

          const getCurrentClass = (klasa_postaci, theme) => {
              if(!klasa_postaci) return '';
              const parts = klasa_postaci.split(' | ');
              if (theme === 'FANTASY' || theme === 'DEFAULT') return parts[0] || '';
              return parts[1] || parts[0] || '';
          };

          const theme = useMemo(() => {
            const customGuildBg = currentGuild?.tlo_szablonu;

            if (globalTheme === 'FANTASY') {
              return {
                appBg: `${customGuildBg || 'bg-[#f4ebd8] text-[#3e2723]'} font-serif`,
                headerBg: 'bg-[#e6cda3] border-[#8d6e63]',
                cardBg: 'bg-[#fff8e1]/90 border-[#d7ccc8] text-[#3e2723]',
                btnPrimary: 'bg-[#5d4037] hover:bg-[#4e342e] text-white',
                logoType: 'FANTASY'
              };
            }

            if (globalTheme === 'CYBERPUNK' || globalTheme === 'SCIFI') {
              return {
                appBg: `${customGuildBg || 'bg-gray-900 text-cyan-50'} font-mono`,
                headerBg: 'bg-gray-800 border-cyan-800',
                cardBg: 'bg-gray-800/90 border-cyan-900 text-cyan-50',
                btnPrimary: 'bg-cyan-600 hover:bg-cyan-500 text-gray-900 font-bold',
                logoType: 'CYBERPUNK'
              };
            }

            return {
              appBg: `${customGuildBg || 'bg-gray-50 text-gray-900'} font-sans`,
              headerBg: 'bg-white border-gray-200 text-gray-900',
              cardBg: 'bg-white/95 border-gray-200 text-gray-900',
              btnPrimary: 'bg-blue-600 hover:bg-blue-700 text-white',
              logoType: 'DEFAULT'
            };
          }, [globalTheme, currentGuild]);

          const renderLogo = (isBig = false) => {
            if (theme.logoType === 'FANTASY') {
              return (
                <div className="relative flex items-center justify-center">
                  <Shield className={`${isBig ? 'w-20 h-20' : 'w-10 h-10'} text-blue-600 fill-blue-600`} />
                  <span className={`absolute ${isBig ? 'text-3xl' : 'text-lg'} font-black text-red-500 -rotate-12 select-none`}>E</span>
                </div>
              );
            }
            if (theme.logoType === 'CYBERPUNK') {
              return (
                <div className="relative flex items-center justify-center">
                  <Shield className={`${isBig ? 'w-20 h-20' : 'w-10 h-10'} text-yellow-500 fill-yellow-500`} />
                  <span className={`absolute ${isBig ? 'text-3xl' : 'text-lg'} font-black text-cyan-400 -rotate-12 select-none`}>E</span>
                </div>
              );
            }
            return <Shield className={`${isBig ? 'w-20 h-20' : 'w-10 h-10'} text-blue-600 fill-blue-600/10`} />;
          };

          const handleAuth = async (e) => {
            e.preventDefault();
            if (authMode === 'login') {
              const user = uzytkownicy.find(
                (u) => (u.email.toLowerCase() === authEmail.toLowerCase() || u.nazwa_uzytkownika.toLowerCase() === authEmail.toLowerCase())
                       && u.haslo_hash === authPassword
              );
              if (!user) return notify('Błąd logowania', 'Nieprawidłowe dane logowania.', 'error');

              setCurrentUserId(user.id_uzytkownika);
              const member = czlonkowieGildii.find((m) => Number(m.id_uzytkownika) === Number(user.id_uzytkownika));
              setCurrentGuildId(member ? member.id_gildii : null);
              setActiveTab(member ? 'kanban' : 'guild');
              notify('Zalogowano', `Witaj ${user.nazwa_uzytkownika}!`, 'success');
            } else {
              if (uzytkownicy.some((u) => u.email.toLowerCase() === authEmail.toLowerCase())) {
                return notify('Błąd', 'Ten email jest już zajęty.', 'error');
              }
              const joinedClass = `${authClassFantasy} | ${authClassSciFi}`;
              const res = await apiCall({ action: 'register', username: authUsername, email: authEmail, password: authPassword, rola: authRole, klasa: joinedClass });
              if (res?.success) {
                await fetchData();
                setCurrentUserId(res.id_uzytkownika);
                setCurrentGuildId(null);
                setActiveTab('guild');
                notify('Konto utworzone', 'Stwórz własną gildię lub dołącz do istniejącej.', 'success');
              }
            }
          };

          const handleSubtaskStatusChange = async (id_czlonka, id_zadania, newStatus) => {
            if (!isGameMaster && Number(currentMember?.id_czlonka) !== Number(id_czlonka)) {
              return notify('Brak uprawnień', 'Możesz zmieniać tylko swoje obowiązki.', 'error');
            }
            
            const res = await apiCall({ action: 'update_subtask', id_czlonka, id_zadania, status_zad: newStatus });
            if (res?.success) {
                await fetchData();
            }
          };

          const handleMainTaskStatusChange = async (id_zadania, newStatus) => {
            const task = zadania.find((t) => Number(t.id_zadania) === Number(id_zadania));
            if (!task || task.status === newStatus) return;

            if (newStatus === 'ZAKONCZONE') {
              if (!isGameMaster) return notify('Brak uprawnień', 'Tylko Mistrz Gry zatwierdza misję.', 'error');
              
              const res = await apiCall({ action: 'complete_task', id_zadania });
              if (res?.success) {
                  await fetchData();
                  notify('Misja ukończona!', 'Złoto i XP zostały rozdane do bazy danych.', 'success');
              }
            } else {
              const res = await apiCall({ action: 'update_task_status', id_zadania, status: newStatus });
              if (res?.success) await fetchData();
            }
          };

          const handleGenerateStory = () => {
            if (!newTaskTitle.trim()) return notify('Wpisz tytuł', 'Podaj tytuł zadania przed użyciem generatora.', 'error');
            setIsGeneratingAi(true);
            setTimeout(() => {
              const text = narrativeTheme === 'CYBERPUNK' || narrativeTheme === 'SCIFI'
                  ? `Protokół "${newTaskTitle}" aktywowany. Zespół musi zabezpieczyć sektor przed upływem czasu.`
                  : `Wielka Rada Gildii ogłasza wyprawę: "${newTaskTitle}". Chwała i złoto czekają na śmiałków!`;
              setNewTaskAiDesc(text);
              setIsGeneratingAi(false);
            }, 500);
          };

          const handleCreateTask = async (e) => {
            e.preventDefault();
            if (!newTaskTitle.trim()) return;

            const res = await apiCall({
                action: 'create_task',
                id_gildii: currentGuildId,
                utworzone_przez: currentMember?.id_czlonka || 1,
                tytul: newTaskTitle.trim(),
                opis: newTaskBasicDesc.trim(),
                opis_ai: newTaskAiDesc.trim(),
                xp: newTaskXp,
                gold: newTaskGold,
                theme: narrativeTheme,
                assignments: newTaskAssignments.filter((a) => a.id_czlonka)
            });

            if (res?.success) {
                setGlobalTheme(narrativeTheme);
                setNewTaskTitle('');
                setNewTaskBasicDesc('');
                setNewTaskAiDesc('');
                setNewTaskAssignments([]);
                setIsNewTaskModalOpen(false);
                notify('Dodano zadanie', 'Zapisano w bazie i na tablicy Kanban.', 'success');
                fetchData();
            }
          };

          const openEditModal = (task) => {
            setEditingTaskId(task.id_zadania);
            setEditTaskTitle(task.tytul);
            setEditTaskBasicDesc(task.opis_podstawowy);
            setEditTaskXp(task.nagroda_xp);
            setEditTaskGold(task.nagroda_waluta);
            const assignments = przypisanieZadan.filter(a => Number(a.id_zadania) === Number(task.id_zadania));
            setEditTaskAssignments(assignments.map(a => ({ ...a })));
            setIsEditTaskModalOpen(true);
          };

          const handleEditTaskSubmit = async (e) => {
            e.preventDefault();
            if (!editTaskTitle.trim()) return;

            const res = await apiCall({
                action: 'edit_task',
                id_zadania: editingTaskId,
                tytul: editTaskTitle.trim(),
                opis: editTaskBasicDesc.trim(),
                xp: editTaskXp,
                gold: editTaskGold,
                assignments: editTaskAssignments.filter((a) => a.id_czlonka)
            });

            if (res?.success) {
                setIsEditTaskModalOpen(false);
                notify('Zaktualizowano', 'Zadanie zostało pomyślnie edytowane.', 'success');
                fetchData();
            }
          };

          const handleCreateGuild = async (e) => {
            e.preventDefault();
            if (!newGuildName.trim()) return;
            const joinedClass = currentUser.klasa_postaci || `${FANTASY_CLASSES[0]} | ${CYBERPUNK_CLASSES[0]}`;
            const res = await apiCall({ action: 'create_guild', nazwa: newGuildName.trim(), opis: newGuildDesc.trim(), id_uzytkownika: currentUserId, klasa_postaci: joinedClass });
            if (res?.success) {
                await fetchData();
                setCurrentGuildId(res.id_gildii);
                setNewGuildName('');
                setNewGuildDesc('');
                notify('Utworzono gildię', 'Zostałeś z sukcesem wpisany do bazy jako lider.', 'success');
            }
          };

          const handleJoinGuild = async (id_gildii) => {
            const isEmpty = !czlonkowieGildii.some((m) => Number(m.id_gildii) === Number(id_gildii));
            const role = isEmpty ? 'MISTRZ_GRY' : 'GRACZ';
            const joinedClass = currentUser.klasa_postaci || `${FANTASY_CLASSES[0]} | ${CYBERPUNK_CLASSES[0]}`;

            const res = await apiCall({ action: 'join_guild', id_uzytkownika: currentUserId, id_gildii, rola: role, klasa_postaci: joinedClass });
            if (res?.success) {
                await fetchData();
                setCurrentGuildId(id_gildii);
                notify('Dołączono', 'Jesteś w gildii.', 'success');
            }
          };

          const handleLeaveGuild = async (id_gildii = currentGuildId) => {
            const member = czlonkowieGildii.find((m) => Number(m.id_gildii) === Number(id_gildii) && Number(m.id_uzytkownika) === Number(currentUserId));
            if (!member) return;
            const res = await apiCall({ action: 'remove_member', id_czlonka: member.id_czlonka });
            if (res?.success) {
                await fetchData();
                setCurrentGuildId(null);
                notify('Opuściłeś gildię', 'Twoje członkostwo zostało usunięte z bazy.');
            }
          };

          const handleBuyOrEquipReward = async (reward) => {
            if (!currentMember) return notify('Brak gildii', 'Dołącz do gildii.', 'error');
            const isOwned = purchasedRewardIds.includes(reward.id_nagrody);

            if (!isOwned && (Number(currentMember.wirtualna_waluta) < reward.koszt)) {
                return notify('Brak złota', 'Nie masz wystarczającej ilości złota.', 'error');
            }
            
            const res = await apiCall({ 
                action: 'buy_reward', 
                id_czlonka: currentMember.id_czlonka, 
                id_gildii: currentGuildId,
                koszt: reward.koszt,
                cel: reward.cel,
                typ: reward.typ,
                wartosc: reward.wartosc,
                id_nagrody: reward.id_nagrody,
                is_owned: isOwned
            });

            if (res?.success) {
                await fetchData();
                notify(isOwned ? 'Założono / Aktywowano!' : 'Kupiono i aktywowano!', `${reward.nazwa}`, 'success');
            }
          };

          if (!currentUserId) {
            return (
              <div className={`min-h-screen flex items-center justify-center p-4 ${theme.appBg}`}>
                <div className={`w-full max-w-md border rounded-lg shadow-sm overflow-hidden ${theme.cardBg}`}>
                  <div className={`p-8 text-center border-b ${theme.headerBg}`}>
                    <div className="flex justify-center mb-3">{renderLogo(true)}</div>
                    <h1 className="text-2xl font-bold">e-Gildia</h1>
                  </div>

                  <div className="p-8">
                    <div className="flex gap-2 mb-6">
                      <button onClick={() => setAuthMode('login')} className={`flex-1 pb-2 text-sm font-semibold border-b-2 ${authMode === 'login' ? 'border-blue-600 text-blue-600' : 'border-transparent opacity-60'}`}>Logowanie</button>
                      <button onClick={() => setAuthMode('register')} className={`flex-1 pb-2 text-sm font-semibold border-b-2 ${authMode === 'register' ? 'border-blue-600 text-blue-600' : 'border-transparent opacity-60'}`}>Rejestracja</button>
                    </div>

                    <form onSubmit={handleAuth} className="space-y-4">
                      {authMode === 'register' && (
                        <>
                          <div>
                            <label className="block text-sm font-medium mb-1">Nazwa użytkownika</label>
                            <input type="text" required value={authUsername} onChange={(e) => setAuthUsername(e.target.value)} className="w-full px-3 py-2 bg-white text-gray-900 border border-gray-300 rounded-md text-sm" />
                          </div>
                          <div className="grid grid-cols-2 gap-3">
                            <div>
                              <label className="block text-sm font-medium mb-1">Domyślna Rola</label>
                              <select value={authRole} onChange={(e) => setAuthRole(e.target.value)} className="w-full px-3 py-2 bg-white text-gray-900 border border-gray-300 rounded-md text-sm">
                                <option value="GRACZ">GRACZ</option>
                                <option value="MISTRZ_GRY">MISTRZ_GRY</option>
                              </select>
                            </div>
                            <div className="space-y-2">
                              <label className="block text-sm font-medium mb-1">Klasy (Fantasy i Cyberpunk)</label>
                              <select value={authClassFantasy} onChange={(e) => setAuthClassFantasy(e.target.value)} className="w-full px-3 py-1.5 bg-white text-gray-900 border border-gray-300 rounded-md text-[10px]">
                                {FANTASY_CLASSES.map((c) => <option key={c} value={c}>{c}</option>)}
                              </select>
                              <select value={authClassSciFi} onChange={(e) => setAuthClassSciFi(e.target.value)} className="w-full px-3 py-1.5 bg-white text-gray-900 border border-gray-300 rounded-md text-[10px]">
                                {CYBERPUNK_CLASSES.map((c) => <option key={c} value={c}>{c}</option>)}
                              </select>
                            </div>
                          </div>
                        </>
                      )}
                      <div>
                        <label className="block text-sm font-medium mb-1">Login lub Email</label>
                        <input type="text" required value={authEmail} onChange={(e) => setAuthEmail(e.target.value)} placeholder="np. admin" className="w-full px-3 py-2 bg-white text-gray-900 border border-gray-300 rounded-md text-sm" />
                      </div>
                      <div>
                        <label className="block text-sm font-medium mb-1">Hasło</label>
                        <input type="password" required value={authPassword} onChange={(e) => setAuthPassword(e.target.value)} placeholder="••••••••" className="w-full px-3 py-2 bg-white text-gray-900 border border-gray-300 rounded-md text-sm" />
                      </div>
                      <button type="submit" className={`w-full py-2.5 font-medium rounded-md ${theme.btnPrimary}`}>
                        {authMode === 'login' ? 'Zaloguj się' : 'Zarejestruj konto'}
                      </button>
                    </form>

                    {authMode === 'login' && (
                      <div className="mt-6 pt-5 border-t border-gray-200 text-xs space-y-2">
                        <div className="font-semibold opacity-80">Konta testowe (kliknij, aby wypełnić):</div>
                        <div className="grid gap-1.5">
                          <button type="button" onClick={() => { setAuthEmail('admin'); setAuthPassword('admin123'); }} className="p-2 rounded border border-gray-200 hover:bg-black/5 flex justify-between items-center text-left">
                            <span><strong>admin</strong> (Mistrz Gry)</span>
                            <span className="px-1.5 py-0.5 bg-black/10 rounded">admin123</span>
                          </button>
                          <button type="button" onClick={() => { setAuthEmail('czlonek1'); setAuthPassword('gracz123'); }} className="p-2 rounded border border-gray-200 hover:bg-black/5 flex justify-between items-center text-left">
                            <span><strong>czlonek1</strong> (Gracz)</span>
                            <span className="px-1.5 py-0.5 bg-black/10 rounded">gracz123</span>
                          </button>
                          <button type="button" onClick={() => { setAuthEmail('czlonek2'); setAuthPassword('gracz123'); }} className="p-2 rounded border border-gray-200 hover:bg-black/5 flex justify-between items-center text-left">
                            <span><strong>czlonek2</strong> (Gracz)</span>
                            <span className="px-1.5 py-0.5 bg-black/10 rounded">gracz123</span>
                          </button>
                        </div>
                      </div>
                    )}

                  </div>
                </div>
              </div>
            );
          }

          return (
            <div className={`min-h-screen transition-colors duration-300 ${theme.appBg}`}>
              <div className="fixed bottom-5 right-5 z-50 flex flex-col gap-2 max-w-sm">
                {notifications.map((n) => (
                  <div key={n.id} className="p-4 bg-white text-gray-900 border border-gray-200 rounded-lg shadow-lg flex items-start gap-3 text-sm">
                    {n.variant === 'error' ? <AlertCircle className="w-5 h-5 text-red-500 shrink-0" /> : <Check className="w-5 h-5 text-green-500 shrink-0" />}
                    <div>
                      <div className="font-semibold">{n.title}</div>
                      <div className="text-gray-600 text-xs mt-0.5">{n.message}</div>
                    </div>
                  </div>
                ))}
              </div>

              <header className={`sticky top-0 z-30 border-b shadow-sm ${theme.headerBg}`}>
                <div className="max-w-7xl mx-auto px-6 h-16 flex items-center justify-between">
                  <div className="flex items-center gap-8">
                    <div className="flex items-center gap-3">
                      {renderLogo(false)}
                      <span className="font-bold text-lg">e-Gildia</span>
                    </div>
                    <nav className="flex gap-2">
                      <button onClick={() => setActiveTab('kanban')} className={`px-3 py-2 text-sm font-medium ${activeTab === 'kanban' ? 'underline underline-offset-4 font-bold' : 'opacity-75 hover:opacity-100'}`}>Tablica Kanban</button>
                      <button onClick={() => setActiveTab('guild')} className={`px-3 py-2 text-sm font-medium ${activeTab === 'guild' ? 'underline underline-offset-4 font-bold' : 'opacity-75 hover:opacity-100'}`}>Gildie i Zespół</button>
                      <button onClick={() => setActiveTab('rewards')} className={`px-3 py-2 text-sm font-medium ${activeTab === 'rewards' ? 'underline underline-offset-4 font-bold' : 'opacity-75 hover:opacity-100'}`}>Sklep</button>
                    </nav>
                  </div>

                  <div className="flex items-center gap-4">
                    {currentGuild && (
                      <div className="flex items-center gap-2 px-3 py-1.5 rounded border border-current/20 bg-black/5 text-sm font-semibold">
                        {renderIcon(currentGuild.avatar_gildii, 'w-4 h-4')}
                        <span>{currentGuild.nazwa}</span>
                      </div>
                    )}

                    {currentMember && (
                      <div className="hidden sm:flex items-center gap-3 text-sm px-3 py-1.5 rounded border border-current/20">
                        <span className="text-xs font-bold px-1.5 py-0.5 rounded bg-black/10">{currentMember.rola}</span>
                        <span>LVL {getLevel(currentMember.punkty_xp)}</span>
                        <span className="flex items-center gap-1 font-semibold"><Coins className="w-4 h-4 text-amber-500" /> {currentMember.wirtualna_waluta}</span>
                      </div>
                    )}

                    <button onClick={() => setActiveTab('profile')} className="flex items-center gap-2 text-sm">
                      <div className={`w-7 h-7 rounded-full flex items-center justify-center bg-black/5 ${currentMember?.ramka_profilu || ''}`}>
                        {renderIcon(currentMember?.avatar_ikona, 'w-4 h-4')}
                      </div>
                      <span className={currentMember?.kolor_nicku || 'font-medium'}>{currentUser?.nazwa_uzytkownika}</span>
                    </button>

                    <button onClick={() => { setCurrentUserId(null); setCurrentGuildId(null); }} className="opacity-60 hover:text-red-500 hover:opacity-100" title="Wyloguj">
                      <LogOut className="w-5 h-5" />
                    </button>
                  </div>
                </div>
              </header>

              <main className="max-w-7xl mx-auto px-6 py-8">
                {!currentGuildId && activeTab !== 'guild' && (
                  <div className={`border rounded-lg p-8 text-center mb-8 ${theme.cardBg}`}>
                    <Users className="w-12 h-12 mx-auto mb-3 opacity-60" />
                    <h2 className="text-xl font-bold mb-2">Nie należysz do żadnej Gildii</h2>
                    <p className="text-sm opacity-75 mb-5">Dołącz do istniejącej gildii lub stwórz własną w zakładce Gildie i Zespół.</p>
                    <button onClick={() => setActiveTab('guild')} className={`px-5 py-2 rounded-md text-sm font-medium ${theme.btnPrimary}`}>
                      Przejdź do Gildii
                    </button>
                  </div>
                )}

                {activeTab === 'kanban' && currentGuildId && (
                  <div className="space-y-6">
                    <div className="flex justify-between items-center">
                      <div className="flex items-center gap-3">
                        {renderIcon(currentGuild?.avatar_gildii, 'w-6 h-6')}
                        <h2 className="text-xl font-bold">Tablica Zadań – {currentGuild?.nazwa}</h2>
                      </div>
                      {isGameMaster && (
                        <button onClick={() => setIsNewTaskModalOpen(true)} className={`px-4 py-2 text-sm font-medium rounded-md flex items-center gap-2 ${theme.btnPrimary}`}>
                          <Plus className="w-4 h-4" /> Nowe zadanie
                        </button>
                      )}
                    </div>

                    <div className="grid grid-cols-1 md:grid-cols-4 gap-5">
                      {STATUS_COLUMNS.map((col) => (
                        <div
                          key={col.id}
                          onDragOver={(e) => e.preventDefault()}
                          onDrop={(e) => {
                            e.preventDefault();
                            if (draggedTaskId) handleMainTaskStatusChange(draggedTaskId, col.id);
                            setDraggedTaskId(null);
                          }}
                          className={`rounded-lg border p-4 min-h-[55vh] flex flex-col gap-3 ${theme.cardBg}`}
                        >
                          <div className="flex justify-between items-center border-b border-current/10 pb-2">
                            <h3 className="font-semibold text-sm">{col.label}</h3>
                            <span className="text-xs px-2 py-0.5 rounded-full bg-black/10 font-bold">
                              {guildTasks.filter((t) => t.status === col.id).length}
                            </span>
                          </div>

                          {guildTasks.filter((t) => t.status === col.id).map((task) => (
                            <div
                              key={task.id_zadania}
                              draggable={isGameMaster || task.status !== 'ZAKONCZONE'}
                              onDragStart={() => setDraggedTaskId(task.id_zadania)}
                              onClick={(e) => {
                                if (e.target.tagName !== 'SELECT' && e.target.tagName !== 'BUTTON' && e.target.tagName !== 'path' && e.target.tagName !== 'svg') {
                                   setGlobalTheme(task.theme || 'DEFAULT');
                                }
                              }}
                              className="p-3.5 rounded-md border border-current/20 bg-black/5 cursor-grab space-y-2.5"
                            >
                              <div className="flex justify-between items-start gap-2">
                                <div className="font-semibold text-sm">{task.tytul}</div>
                                {isGameMaster && task.status !== 'ZAKONCZONE' && (
                                  <button onClick={(e) => { e.stopPropagation(); openEditModal(task); }} className="text-blue-500 opacity-60 hover:opacity-100 flex-shrink-0">
                                    <Pencil className="w-4 h-4" />
                                  </button>
                                )}
                              </div>
                              {task.opis_fabularny_ai && <p className="text-xs italic opacity-80">{task.opis_fabularny_ai}</p>}
                              <div className="flex gap-2 text-[11px] font-medium">
                                <span className="px-2 py-0.5 rounded border border-current/30 flex items-center gap-1"><Trophy className="w-3 h-3"/> {task.nagroda_xp}</span>
                                <span className="px-2 py-0.5 rounded border border-current/30 flex items-center gap-1"><Coins className="w-3 h-3"/> {task.nagroda_waluta}</span>
                              </div>

                              <div className="space-y-1.5 pt-2 border-t border-current/10">
                                {przypisanieZadan.filter((a) => Number(a.id_zadania) === Number(task.id_zadania)).map((assign, i) => {
                                  const member = guildMembers.find((m) => Number(m.id_czlonka) === Number(assign.id_czlonka));
                                  const isMe = Number(currentMember?.id_czlonka) === Number(assign.id_czlonka);
                                  return (
                                    <div key={i} className="text-xs p-2 rounded bg-white/50 text-gray-900 border border-gray-200 space-y-1">
                                      <div className="flex justify-between items-center">
                                        <span className={`font-semibold ${member?.kolor_nicku || ''}`}>{member?.user?.nazwa_uzytkownika}</span>
                                        <select
                                          value={assign.status_zad}
                                          disabled={!isGameMaster && !isMe}
                                          onChange={(e) => handleSubtaskStatusChange(assign.id_czlonka, task.id_zadania, e.target.value)}
                                          className="text-[10px] border rounded px-1 py-0.5 bg-white text-gray-900"
                                        >
                                          <option value="DO_ZROBIENIA">Do zrobienia</option>
                                          <option value="W_TRAKCIE">W trakcie</option>
                                          <option value="ZAKONCZONE">Zakończone</option>
                                        </select>
                                      </div>
                                      <div className="text-gray-700">{assign.czynnosc}</div>
                                    </div>
                                  );
                                })}
                              </div>
                            </div>
                          ))}
                        </div>
                      ))}
                    </div>
                  </div>
                )}

                {activeTab === 'guild' && (
                  <div className="space-y-8">
                    <div className={`border rounded-lg p-6 ${theme.cardBg}`}>
                      <div className="flex justify-between items-center mb-4">
                        <h2 className="text-lg font-bold">Lista Gildii</h2>
                        {currentGuildId && (
                          <button onClick={() => handleLeaveGuild(currentGuildId)} className="px-3 py-1.5 text-xs font-semibold rounded border border-red-500 text-red-500 hover:bg-red-500 hover:text-white">
                            Opuść gildię ({currentGuild?.nazwa})
                          </button>
                        )}
                      </div>

                      <div className="grid grid-cols-1 md:grid-cols-3 gap-4">
                        {gildie.map((g) => {
                          const isMember = czlonkowieGildii.some((m) => Number(m.id_gildii) === Number(g.id_gildii) && Number(m.id_uzytkownika) === Number(currentUserId));
                          const isCurrent = Number(currentGuildId) === Number(g.id_gildii);
                          return (
                            <div key={g.id_gildii} className={`p-4 rounded-lg border flex flex-col justify-between gap-3 ${isCurrent ? 'ring-2 ring-blue-500' : 'border-current/20'}`}>
                              <div className="flex items-start gap-3">
                                <div className="w-10 h-10 rounded-lg bg-black/5 flex items-center justify-center border border-current/20 shrink-0">
                                  {renderIcon(g.avatar_gildii, 'w-6 h-6')}
                                </div>
                                <div>
                                  <h3 className="font-bold text-sm">{g.nazwa}</h3>
                                  <p className="text-xs opacity-75 mt-1">{g.opis}</p>
                                </div>
                              </div>
                              <div className="flex gap-2">
                                {isMember ? (
                                  <button onClick={() => setCurrentGuildId(g.id_gildii)} disabled={isCurrent} className={`w-full py-1.5 text-xs font-medium rounded border ${isCurrent ? 'opacity-50' : theme.btnPrimary}`}>
                                    {isCurrent ? 'Aktywna' : 'Wejdź do gildii'}
                                  </button>
                                ) : (
                                  <button onClick={() => handleJoinGuild(g.id_gildii)} className={`w-full py-1.5 text-xs font-medium rounded ${theme.btnPrimary}`}>
                                    Dołącz do gildii
                                  </button>
                                )}
                              </div>
                            </div>
                          );
                        })}
                      </div>
                    </div>

                    <div className="grid grid-cols-1 lg:grid-cols-3 gap-6">
                      <div className={`border rounded-lg p-6 ${theme.cardBg}`}>
                        <h3 className="text-base font-bold mb-3">Załóż Nową Gildię</h3>
                        <form onSubmit={handleCreateGuild} className="space-y-3">
                          <input type="text" required placeholder="Nazwa gildii" value={newGuildName} onChange={(e) => setNewGuildName(e.target.value)} className="w-full px-3 py-2 bg-transparent border border-current/30 rounded text-sm" />
                          <textarea rows={2} placeholder="Opis gildii" value={newGuildDesc} onChange={(e) => setNewGuildDesc(e.target.value)} className="w-full px-3 py-2 bg-transparent border border-current/30 rounded text-sm" />
                          <button type="submit" className={`w-full py-2 text-sm font-medium rounded ${theme.btnPrimary}`}>Utwórz gildię</button>
                        </form>
                      </div>

                      <div className={`lg:col-span-2 border rounded-lg p-6 ${theme.cardBg}`}>
                        <h3 className="text-base font-bold mb-4">Członkowie Gildii ({currentGuild?.nazwa || 'Brak'})</h3>
                        {currentGuildId ? (
                          <table className="w-full text-left text-sm">
                            <thead>
                              <tr className="border-b border-current/20 opacity-75">
                                <th className="pb-2">Użytkownik</th>
                                <th className="pb-2">Ranga</th>
                                <th className="pb-2">Klasa (Zależnie od Motywu)</th>
                                <th className="pb-2 text-right">Złoto / Akcje</th>
                              </tr>
                            </thead>
                            <tbody className="divide-y divide-current/10">
                              {guildMembers.map((m) => (
                                <tr key={m.id_czlonka}>
                                  <td className="py-3">
                                    <div className="flex items-center gap-2.5">
                                      <div className={`w-8 h-8 rounded-full bg-black/5 flex items-center justify-center ${m.ramka_profilu || ''}`}>
                                        {renderIcon(m.avatar_ikona, 'w-4 h-4')}
                                      </div>
                                      <div>
                                        <div className={m.kolor_nicku || 'font-medium'}>{m.user?.nazwa_uzytkownika}</div>
                                        {m.tytul_kosmetyczny && <div className="text-[11px] italic opacity-75">« {m.tytul_kosmetyczny} »</div>}
                                      </div>
                                    </div>
                                  </td>
                                  <td className="py-3">
                                    {isGameMaster ? (
                                      <select
                                        value={m.rola}
                                        onChange={async (e) => {
                                          await apiCall({ action: 'update_role', id_czlonka: m.id_czlonka, rola: e.target.value });
                                          fetchData();
                                        }}
                                        className="px-2 py-1 text-xs rounded border border-current/30 bg-transparent"
                                      >
                                        <option value="GRACZ" className="text-black">GRACZ</option>
                                        <option value="MISTRZ_GRY" className="text-black">MISTRZ_GRY</option>
                                      </select>
                                    ) : (
                                      <span className="text-xs font-semibold">{m.rola}</span>
                                    )}
                                  </td>
                                  <td className="py-3">
                                    <span className="text-xs opacity-90">{getCurrentClass(m.klasa_postaci, globalTheme)}</span>
                                  </td>
                                  <td className="py-3 text-right">
                                    <span className="font-semibold mr-2">{m.wirtualna_waluta} zł</span>
                                    {isGameMaster && Number(m.id_czlonka) !== Number(currentMember?.id_czlonka) && (
                                      <button onClick={async () => {
                                          await apiCall({ action: 'remove_member', id_czlonka: m.id_czlonka });
                                          fetchData();
                                      }} className="text-red-500 hover:opacity-75">
                                        <Trash2 className="w-4 h-4 inline" />
                                      </button>
                                    )}
                                  </td>
                                </tr>
                              ))}
                            </tbody>
                          </table>
                        ) : (
                          <p className="text-sm opacity-60">Dołącz do gildii, aby zobaczyć członków.</p>
                        )}
                      </div>
                    </div>
                  </div>
                )}

                {activeTab === 'rewards' && (
                  <div className="space-y-8">
                    <div className={`border p-6 rounded-lg flex justify-between items-center ${theme.cardBg}`}>
                      <div>
                        <h2 className="text-xl font-bold">Sklep Nagród</h2>
                        <p className="text-sm opacity-75">
                          Wydawaj swoje złoto na nagrody, awatary i kolory nicku. {isGameMaster && "Mistrz Gry może także kupować herby i tła dla całej gildii."}
                        </p>
                      </div>
                      <div className="flex items-center gap-2 px-4 py-2 rounded border border-current/20 font-bold text-lg">
                        <Coins className="w-6 h-6 text-amber-500" /> {currentMember?.wirtualna_waluta || 0}
                      </div>
                    </div>

                    {['FANTASY', 'CYBERPUNK'].map((motywGroup) => {
                      const groupRewards = REWARDS_CATALOG.filter(r => 
                        r.motyw === motywGroup && 
                        (r.cel === 'GRACZ' || (isGameMaster && r.cel === 'GILDIA'))
                      );

                      if (groupRewards.length === 0) return null;

                      return (
                        <div key={motywGroup} className="space-y-4">
                          <div className="flex items-center gap-3 border-b border-current/20 pb-2">
                            {motywGroup === 'FANTASY' ? <Sword className="w-6 h-6 text-rose-500"/> : <Rocket className="w-6 h-6 text-cyan-500"/>}
                            <h3 className="text-xl font-bold uppercase tracking-wider">
                              Kolekcja {motywGroup === 'FANTASY' ? 'Średniowiecze / Fantasy' : 'Cyberpunk'}
                            </h3>
                          </div>
                          
                          <div className="grid grid-cols-1 md:grid-cols-3 gap-5">
                            {groupRewards.map((reward) => {
                              const isOwned = purchasedRewardIds.includes(reward.id_nagrody);
                              const canAfford = (Number(currentMember?.wirtualna_waluta) || 0) >= reward.koszt;

                              return (
                                <div key={reward.id_nagrody} className={`border rounded-lg p-5 flex flex-col justify-between gap-4 ${theme.cardBg}`}>
                                  <div>
                                    <div className="flex justify-between items-center text-xs font-semibold mb-2">
                                      <span className={`px-2 py-0.5 rounded bg-black/10 ${reward.cel === 'GILDIA' ? 'text-amber-600' : ''}`}>{reward.kategoria}</span>
                                      <span className="flex items-center gap-1"><Coins className="w-3.5 h-3.5 text-amber-500" /> {reward.koszt}</span>
                                    </div>
                                    <h3 className="font-bold text-base">{reward.nazwa}</h3>
                                    <p className="text-xs opacity-75 mt-1">{reward.opis}</p>
                                  </div>

                                  <button
                                    onClick={() => handleBuyOrEquipReward(reward)}
                                    disabled={!isOwned && !canAfford}
                                    className={`w-full py-2 rounded text-xs font-semibold ${isOwned || canAfford ? theme.btnPrimary : 'opacity-40 cursor-not-allowed border border-current'}`}
                                  >
                                    {isOwned ? 'Załóż / Aktywuj ponownie' : 'Kup i aktywuj'}
                                  </button>
                                </div>
                              );
                            })}
                          </div>
                        </div>
                      );
                    })}
                  </div>
                )}

                {activeTab === 'profile' && currentUser && (
                  <div className={`max-w-xl mx-auto border rounded-lg p-6 space-y-5 ${theme.cardBg}`}>
                    <div className="flex items-center gap-4">
                      <div className={`w-16 h-16 rounded-full bg-black/5 flex items-center justify-center border border-current/20 ${currentMember?.ramka_profilu || ''}`}>
                        {renderIcon(currentMember?.avatar_ikona, 'w-8 h-8')}
                      </div>
                      <div>
                        <h2 className={`text-xl font-bold ${currentMember?.kolor_nicku || ''}`}>{currentUser.nazwa_uzytkownika}</h2>
                        {currentMember?.tytul_kosmetyczny && <div className="text-xs italic opacity-80">« {currentMember.tytul_kosmetyczny} »</div>}
                        <div className="text-xs opacity-60">{currentUser.email}</div>
                      </div>
                    </div>

                    {currentMember && (
                      <div className="space-y-3 pt-4 border-t border-current/10 text-sm">
                        <div className="flex justify-between">
                          <span className="opacity-75">Gildia:</span>
                          <span className="font-semibold">{currentGuild?.nazwa}</span>
                        </div>
                        <div className="flex justify-between">
                          <span className="opacity-75">Ranga:</span>
                          <span className="font-semibold">{currentMember.rola}</span>
                        </div>
                        <div className="flex justify-between">
                          <span className="opacity-75">Aktywna Klasa (Motyw):</span>
                          <span className="font-semibold">{getCurrentClass(currentMember.klasa_postaci, globalTheme)}</span>
                        </div>
                        <div className="pt-2">
                          <div className="flex justify-between text-xs mb-1">
                            <span>Poziom {getLevel(currentMember.punkty_xp)}</span>
                            <span>{currentMember.punkty_xp} XP</span>
                          </div>
                          <div className="w-full h-2 bg-black/10 rounded-full overflow-hidden">
                            <div className="h-full bg-blue-600" style={{ width: `${getProgress(currentMember.punkty_xp)}%` }} />
                          </div>
                        </div>
                      </div>
                    )}
                  </div>
                )}
              </main>

              {isNewTaskModalOpen && (
                <div className="fixed inset-0 z-50 bg-black/60 flex items-center justify-center p-4">
                  <div className={`border rounded-lg w-full max-w-lg p-6 space-y-4 ${theme.cardBg}`}>
                    <div className="flex justify-between items-center border-b border-current/10 pb-3">
                      <h3 className="font-bold text-lg">Nowe Zadanie</h3>
                      <button onClick={() => setIsNewTaskModalOpen(false)}>✕</button>
                    </div>

                    <form onSubmit={handleCreateTask} className="space-y-4">
                      <input type="text" required placeholder="Tytuł zadania" value={newTaskTitle} onChange={(e) => setNewTaskTitle(e.target.value)} className="w-full px-3 py-2 bg-transparent border border-current/30 rounded text-sm" />
                      <textarea rows={2} placeholder="Opis techniczny" value={newTaskBasicDesc} onChange={(e) => setNewTaskBasicDesc(e.target.value)} className="w-full px-3 py-2 bg-transparent border border-current/30 rounded text-sm" />

                      <div className="p-3 rounded border border-current/20 bg-black/5 space-y-2">
                        <div className="flex justify-between items-center">
                          <span className="text-xs font-semibold">Klimat zadania i szablonu:</span>
                          <div className="flex gap-2">
                            <select
                              value={narrativeTheme}
                              onChange={(e) => {
                                setNarrativeTheme(e.target.value);
                                setGlobalTheme(e.target.value);
                              }}
                              className="px-2 py-1 text-xs rounded border border-current/30 bg-white text-black"
                            >
                              <option value="FANTASY">Fantasy (Średniowiecze)</option>
                              <option value="CYBERPUNK">Cyberpunk</option>
                              <option value="DEFAULT">Standardowy</option>
                            </select>
                            <button type="button" onClick={handleGenerateStory} className="px-2.5 py-1 text-xs font-medium rounded border border-current/30">
                              {isGeneratingAi ? '...' : 'Generuj AI'}
                            </button>
                          </div>
                        </div>
                        <textarea rows={2} placeholder="Opis fabularny..." value={newTaskAiDesc} onChange={(e) => setNewTaskAiDesc(e.target.value)} className="w-full px-2 py-1.5 bg-transparent border border-current/20 rounded text-xs italic" />
                      </div>

                      <div className="grid grid-cols-2 gap-3">
                        <div>
                          <label className="text-xs block mb-1">Nagroda XP</label>
                          <input type="number" value={newTaskXp} onChange={(e) => setNewTaskXp(e.target.value)} className="w-full px-3 py-1.5 bg-transparent border border-current/30 rounded text-sm" />
                        </div>
                        <div>
                          <label className="text-xs block mb-1">Nagroda Złota</label>
                          <input type="number" value={newTaskGold} onChange={(e) => setNewTaskGold(e.target.value)} className="w-full px-3 py-1.5 bg-transparent border border-current/30 rounded text-sm" />
                        </div>
                      </div>

                      <div className="space-y-2">
                        <div className="flex justify-between items-center">
                          <span className="text-xs font-semibold">Przypisz członków:</span>
                          <button type="button" onClick={() => setNewTaskAssignments((prev) => [...prev, { id_czlonka: guildMembers[0]?.id_czlonka || 1, czynnosc: '' }])} className="text-xs underline text-blue-500">
                            + Dodaj obowiązek
                          </button>
                        </div>
                        {newTaskAssignments.map((a, idx) => (
                          <div key={idx} className="flex gap-2">
                            <select value={a.id_czlonka} onChange={(e) => setNewTaskAssignments((prev) => prev.map((x, i) => (i === idx ? { ...x, id_czlonka: Number(e.target.value) } : x)))} className="px-2 py-1 text-xs rounded border border-current/30 bg-white text-black w-1/3">
                              {guildMembers.map((m) => <option key={m.id_czlonka} value={m.id_czlonka}>{m.user?.nazwa_uzytkownika}</option>)}
                            </select>
                            <input type="text" placeholder="Obowiązek..." value={a.czynnosc} onChange={(e) => setNewTaskAssignments((prev) => prev.map((x, i) => (i === idx ? { ...x, czynnosc: e.target.value } : x)))} className="flex-1 px-2 py-1 text-[11px] rounded border border-current/30 bg-transparent" />
                            <button type="button" onClick={() => setNewTaskAssignments(prev => prev.filter((_, i) => i !== idx))} className="text-red-500 px-1 font-bold">✕</button>
                          </div>
                        ))}
                      </div>

                      <button type="submit" className={`w-full py-2 rounded font-medium text-sm mt-2 ${theme.btnPrimary}`}>Dodaj zadanie</button>
                    </form>
                  </div>
                </div>
              )}

              {isEditTaskModalOpen && (
                <div className="fixed inset-0 z-50 bg-black/60 flex items-center justify-center p-4">
                  <div className={`border rounded-lg w-full max-w-lg p-6 space-y-4 ${theme.cardBg}`}>
                    <div className="flex justify-between items-center border-b border-current/10 pb-3">
                      <h3 className="font-bold text-lg">Edytuj Zadanie</h3>
                      <button onClick={() => setIsEditTaskModalOpen(false)}>✕</button>
                    </div>

                    <form onSubmit={handleEditTaskSubmit} className="space-y-4">
                      <input type="text" required placeholder="Tytuł zadania" value={editTaskTitle} onChange={(e) => setEditTaskTitle(e.target.value)} className="w-full px-3 py-2 bg-transparent border border-current/30 rounded text-sm font-semibold" />
                      <textarea rows={2} placeholder="Opis techniczny" value={editTaskBasicDesc} onChange={(e) => setEditTaskBasicDesc(e.target.value)} className="w-full px-3 py-2 bg-transparent border border-current/30 rounded text-sm" />

                      <div className="grid grid-cols-2 gap-3">
                        <div>
                          <label className="text-xs block mb-1 font-semibold">Nagroda XP</label>
                          <input type="number" value={editTaskXp} onChange={(e) => setEditTaskXp(e.target.value)} className="w-full px-3 py-1.5 bg-transparent border border-current/30 rounded text-sm" />
                        </div>
                        <div>
                          <label className="text-xs block mb-1 font-semibold">Nagroda Złota</label>
                          <input type="number" value={editTaskGold} onChange={(e) => setEditTaskGold(e.target.value)} className="w-full px-3 py-1.5 bg-transparent border border-current/30 rounded text-sm" />
                        </div>
                      </div>

                      <div className="space-y-2">
                        <div className="flex justify-between items-center mt-2">
                          <span className="text-xs font-semibold">Przypisz członków:</span>
                          <button type="button" onClick={() => setEditTaskAssignments((prev) => [...prev, { id_czlonka: guildMembers[0]?.id_czlonka || 1, czynnosc: '', status_zad: 'DO_ZROBIENIA' }])} className="text-xs underline text-blue-500">
                            + Dodaj obowiązek
                          </button>
                        </div>
                        {editTaskAssignments.map((a, idx) => (
                          <div key={idx} className="flex gap-2">
                            <select value={a.id_czlonka} onChange={(e) => setEditTaskAssignments((prev) => prev.map((x, i) => (i === idx ? { ...x, id_czlonka: Number(e.target.value) } : x)))} className="px-2 py-1 text-[11px] rounded border border-current/30 bg-white text-black w-1/3">
                              {guildMembers.map((m) => <option key={m.id_czlonka} value={m.id_czlonka}>{m.user?.nazwa_uzytkownika}</option>)}
                            </select>
                            <input type="text" placeholder="Obowiązek..." value={a.czynnosc} onChange={(e) => setEditTaskAssignments((prev) => prev.map((x, i) => (i === idx ? { ...x, czynnosc: e.target.value } : x)))} className="flex-1 px-2 py-1 text-[11px] rounded border border-current/30 bg-transparent" />
                            <button type="button" onClick={() => setEditTaskAssignments(prev => prev.filter((_, i) => i !== idx))} className="text-red-500 px-1 font-bold">✕</button>
                          </div>
                        ))}
                      </div>

                      <button type="submit" className={`w-full py-2 rounded font-medium text-sm mt-2 ${theme.btnPrimary}`}>Zapisz zmiany</button>
                    </form>
                  </div>
                </div>
              )}
            </div>
          );
        }

        ReactDOM.createRoot(document.getElementById('root')).render(React.createElement(App));
    </script>
</body>
</html>