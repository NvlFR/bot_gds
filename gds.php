<?php

date_default_timezone_set('Asia/Jakarta');

$Merah = "\033[31m";
$Hijau = "\033[32m";
$Kuning = "\033[33m";
$Biru = "\033[34m";
$Ungu = "\033[35m";
$Cyan = "\033[36m";
$Putih = "\033[37m";

//variable penting
$jam = "[".date("H:i:s")."]";
$host = "https://gds-id.sqiva.com";
$host = "https://gds-id.sqiva.com";

// Argument Parsing for Worker Mode
$options = getopt("", ["task:", "tab:", "delay:", "email:", "chatid:", "username:"]); // Added username
$isWorker = isset($options['task']);
$workerTabId = $options['tab'] ?? 1;
$workerDelay = $options['delay'] ?? 0;
$workerEmail = $options['email'] ?? "";
$workerChatId = $options['chatid'] ?? "";
$workerUsername = $options['username'] ?? "";

if ($isWorker) {
    $tab = $workerTabId;
    $taskId = $options['task'];
    // Silent startup or formatted output later
    $tab = $workerTabId;
    $taskId = $options['task'];
} else {
    $tab = "Induk"; 
}

include "includer.php";

// Account Management Logic
$accountsFile = "accounts.json";

function get_input($prompt, $type = 'text', $required = true, $min = null, $max = null, $regex = null, $lookupData = null) {
    global $Merah, $Putih, $Kuning, $Hijau;
    while (true) {
        echo "{$Putih}$prompt";
        $input = trim(fgets(STDIN));

        if ($required && $input === '') {
            echo "{$Merah}Input tidak boleh kosong!{$Putih}\n";
            continue;
        }
        
        if ($input === '' && !$required) return '';

        if ($regex) {
            if (!preg_match($regex, $input)) {
                 echo "{$Merah}Format input salah!{$Putih}\n";
                 continue;
            }
        }

        if ($type === 'number') {
            if (!is_numeric($input)) {
                echo "{$Merah}Input harus berupa angka!{$Putih}\n";
                continue;
            }
            if ($min !== null && $input < $min) {
                 echo "{$Merah}Nilai minimal adalah $min!{$Putih}\n";
                 continue;
            }
            if ($max !== null && $input > $max) {
                 echo "{$Merah}Nilai maksimal adalah $max!{$Putih}\n";
                 continue;
            }
        } elseif ($type === 'email') {
            if (!filter_var($input, FILTER_VALIDATE_EMAIL)) {
                echo "{$Merah}Format email tidak valid!{$Putih}\n";
                continue;
            }
        } elseif ($type === 'date') {
            if (!preg_match('/^\d{2}\/\d{2}\/\d{4}$/', $input)) {
                 echo "{$Merah}Format tanggal salah! Gunakan DD/MM/YYYY (Contoh: 28/01/2026){$Putih}\n";
                 continue;
            }
            // Check if date is in the past
            $inputDate = DateTime::createFromFormat('d/m/Y', $input);
            $today = new DateTime('today'); // midnight today
            if ($inputDate < $today) {
                echo "{$Merah}Tanggal tidak boleh kurang dari hari ini! ({$today->format('d/m/Y')}){$Putih}\n";
                continue;
            }
        } elseif ($type === 'alpha_space') {
             if (!preg_match('/^[a-zA-Z\s]+$/', $input)) {
                 echo "{$Merah}Input hanya boleh huruf dan spasi!{$Putih}\n";
                 continue;
             }
        } elseif ($type === 'nik') {
             if (!preg_match('/^\d{16}$/', $input)) {
                 echo "{$Merah}NIK harus 16 digit angka!{$Putih}\n";
                 continue;
             }
        } elseif ($type === 'station') {
             if (!preg_match('/^[A-Z]+$/', strtoupper($input))) {
                 echo "{$Merah}Kode Stasiun hanya boleh HURUF (Contoh: GMR, SGU, YK)!{$Putih}\n";
                 continue;
             }
        } elseif ($type === 'station_lookup') {
             $found = false;
             $inputUpper = strtoupper($input);
             // Assume $lookupData is $stasiunlist (array of objects/arrays)
             // We need to search by station_code
             foreach ($lookupData as $st) {
                 if ($st['station_code'] === $inputUpper) {
                     echo "{$Hijau}Ditemukan: {$st['station_name']} ({$st['station_code']}){$Putih}\n";
                     $found = true;
                     return $inputUpper; // Return normalized Upper Case Code
                 }
             }
             if (!$found) {
                 echo "{$Merah}Kode Stasiun '$inputUpper' tidak ditemukan dalam database! Cek list diatas.{$Putih}\n";
                 continue;
             }
        } elseif ($type === 'confirm') {
             if (strtolower($input) !== 'y' && strtolower($input) !== 'n') {
                 continue;
             }
        }

        return $input;
    }
}

function loadAccounts() {
    global $accountsFile;
    if (!file_exists($accountsFile)) return [];
    return json_decode(file_get_contents($accountsFile), true) ?? [];
}

function saveAccounts($accounts) {
    global $accountsFile;
    file_put_contents($accountsFile, json_encode($accounts, JSON_PRETTY_PRINT));
}

// --- MASTER MODE FLOW ---
if (!$isWorker) {
    $accounts = loadAccounts();
    $activeAccount = null;

    // 1. ACCOUNT MANAGER LOOP
    while(true){ // Outer Wrapper Loop to allow returning to Account Manager
    while (true) {
        $settingsData = json_decode(@file_get_contents("settings.json"), true);
        $pEnabled = $settingsData['proxy']['enabled'] ?? false;
        $pStatusText = $pEnabled ? "{$Hijau}ON{$Putih}" : "{$Merah}OFF{$Putih}";

        echo "\nProxy Status: $pStatusText\n";
        echo "{$Ungu}=== ACCOUNT MANAGER ==={$Putih}\n";
        echo "Pilih Akun:\n";
        foreach ($accounts as $idx => $acc) {
            $num = $idx + 1;
            echo "{$num}. {$acc['username']}\n";
        }
        $newIdx = count($accounts) + 1;
        $resetIdx = count($accounts) + 2;
        echo "{$newIdx}. Tambah Akun Baru\n";
        echo "{$Merah}{$resetIdx}. Reset Semua Akun{$Putih}\n";
        echo "\n[T] Setting Proxy\n";
        
        echo "{$Putih}Pilihan :: {$Kuning}";
        $pilih = trim(fgets(STDIN));
        
        if ($pilih == $resetIdx) {
            echo "\n{$Merah}=== KONFIRMASI RESET ==={$Putih}\n";
            $confirm = get_input("Apakah anda yakin ingin menghapus SEMUA akun? (y/n): ", "confirm");
            if (strtolower($confirm) == 'y') {
                $accounts = [];
                saveAccounts($accounts);
                // Logout all sessions on server
                foreach (glob("cookie_*") as $cf) {
                    $c = file_get_contents($cf);
                    if ($c) signout($c); // Fire and forget
                    unlink($cf);
                }
                echo "{$Hijau}Semua akun & sesi berhasil dihapus (Logot Server + Local).{$Putih}\n";
            }
            continue;
        } elseif (strtoupper($pilih) === 'T') {
            // Settings Menu
            while (true) {
                $settings = json_decode(file_get_contents("settings.json"), true);
                $status = $settings['proxy']['enabled'] ? "{$Hijau}ENABLED{$Putih}" : "{$Merah}DISABLED{$Putih}";
                echo "\n{$Ungu}=== PROXY SETTINGS ==={$Putih}\n";
                echo "Status: $status\n";
                echo "1. Toggle Proxy (ON/OFF)\n";
                echo "2. Update Proxy Details\n";
                echo "3. Kembali\n";
                $pS = get_input("Pilihan: ");
                if ($pS == 1) {
                    $settings['proxy']['enabled'] = !$settings['proxy']['enabled'];
                    file_put_contents("settings.json", json_encode($settings, JSON_PRETTY_PRINT));
                } elseif ($pS == 2) {
                    $settings['proxy']['host'] = get_input("Host Proxy: ");
                    $settings['proxy']['port'] = (int)get_input("Port Proxy: ", "number");
                    $settings['proxy']['user'] = get_input("Username Proxy: ");
                    $settings['proxy']['pass'] = get_input("Password Proxy: ");
                    $t = get_input("Type (1: HTTP, 2: SOCKS5): ", "number");
                    $settings['proxy']['type'] = ($t == 2) ? "CURLPROXY_SOCKS5" : "CURLPROXY_HTTP";
                    $settings['proxy']['enabled'] = true;
                    file_put_contents("settings.json", json_encode($settings, JSON_PRETTY_PRINT));
                } else {
                    break;
                }
            }
            continue;
        } elseif ($pilih == $newIdx) {
            // Add New Account
            echo "\n{$Ungu}=== TAMBAH AKUN BARU ==={$Putih}\n";
            $u = get_input("Username (GDS): ");
            $p = get_input("Password (GDS): ");
            $c = get_input("ChatID Telegram: ");
            $e = get_input("Email (Default): ", "email", false); // Optional fallback
            
            $accounts[] = [ 'username' => $u, 'password' => $p, 'email' => $e, 'chatId' => $c ];
            saveAccounts($accounts);
            echo "{$Hijau}Akun berhasil ditambahkan!{$Putih}\n";
        } elseif (isset($accounts[$pilih - 1])) {
            // Select Account & Login Immediately
            $activeAccount = $accounts[$pilih - 1];
            $currentIdx = $pilih - 1; 

            // Credentials
            $username = $activeAccount['username'];
            $password = $activeAccount['password'];
            $emPemesanGlobal = $activeAccount['email'];
            $chatIdGlobal = $activeAccount['chatId'];
            
            // Cookie Setup
            $cookieFile = "cookie_" . md5($username);
            
            // Login Check
            $cookie = @file_get_contents($cookieFile);
            $session = getBalance($cookie) ?? '';
            
            if ($session == null) {
                echo "{$Kuning}Sesi kadaluarsa/invalid. Membersihkan sesi lama...{$Putih}\n";
                // CRITICAL FIX: Logout the OLD cookie if it exists to prevent 'Account Stuck' (333)
                if ($cookie) signout($cookie); 
                
                echo "{$Kuning}Mencoba login baru...{$Putih}\n";
                $login = Fungsi::parse(signin($username, $password));
                $cookie = $login['cookie'];
                if (!$cookie) { echo "{$Merah}Login Gagal.{$Putih}\n"; continue; } // Retry loop
                file_put_contents($cookieFile, $cookie);
            } else {
                echo "{$Hijau}Login berhasil menggunakan sesi tersimpan!{$Putih}\n";
            }
            break; // Exit Account Loop -> Go to Master Menu
        }
    }

    echo "{$Kuning}informasi:$Putih Anda saat ini login sebagai: {$Hijau}$username{$Putih}\n";
    echo "{$Kuning}informasi:$Putih Anda saat ini berada di Tab Induk\n";

    // 2. MASTER MENU LOOP
    while(true) {
        echo "\n{$Ungu}=== MENU UTAMA ==={$Putih}\n";
        echo "1. Add New Tab\n";
        echo "2. Logout\n";
        echo "Pilih Menu: ";
        $pilihMenu = trim(fgets(STDIN));

        if ($pilihMenu == 1) {
            // Add New Tab
            echo "\n";
            $nextTask = 1; // Auto-increment or ask? Client example says "nomor tab: 1"
            
            $tabNum = get_input("Nomor Tab: ", "number");
            $delayInput = get_input("Jeda Spam (detik): ", "number");
            $emailInput = get_input("Email Spam: ", "email");
            
            echo "Launching CMD...\n";

            // Spawn Logic with Args
            $cmdArgs = "--task=$tabNum --tab=$tabNum --delay=$delayInput --email=$emailInput --chatid=$chatIdGlobal --username=$username";
            
            if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
                // WINDOWS
                pclose(popen("start \"Worker Tab $tabNum\" cmd /k php gds.php $cmdArgs", "r"));
            } else {
                // LINUX / UBUNTU
                // Try gnome-terminal
                if (exec("which gnome-terminal")) {
                     exec("gnome-terminal -- bash -c 'php gds.php $cmdArgs; exec bash'");
                } elseif (exec("which xterm")) {
                     exec("xterm -e 'php gds.php $cmdArgs; read'"); // read to keep window open
                } else {
                    // Fallback to manual if no GUI terminal found
                    echo "{$Merah}Tidak dapat membuka terminal otomatis (gnome-terminal/xterm tidak ditemukan).{$Putih}\n";
                    echo "Silakan jalankan manual: {$Hijau}php gds.php $cmdArgs{$Putih}\n";
                }
            }
            // Loop back to menu
        } elseif ($pilihMenu == 2) {
            // Logout
            echo "Logout...\n";
            // Check if user wants to switch account or exit? Client says "Logout"
            // Usually means back to Account Manager
            if (isset($cookieFile) && file_exists($cookieFile)) {
                $c = file_get_contents($cookieFile);
                if ($c) signout($c); // Server logout
                unlink($cookieFile); // Local delete
            }
            // Recursive recall of script? Or just break outer loop? 
            // Since we are in a script, 'exit' ends specific process. 
            // To go back to Account Manager, we can wrap everything in a big loop or just exit and ask user to re-run.
            // Client requirement: "2. Logout" -> Back to Account Select?
            // Let's just exit for now, simpler.
            echo "{$Hijau}Berhasil Logout{$Putih}\n";
            sleep(1);
            break; // Break Master Menu Loop -> Go to Outer Wrapper -> Restart Account Manager
        }
    }
    } // End Outer Wrapper Loop
} else {
    // --- WORKER MODE SETUP ---
    // Load Specific Session
    if (!$workerUsername) {
        echo "{$Merah}Error: Worker started without username!{$Putih}\n";
        exit;
    }
    $cookieFile = "cookie_" . md5($workerUsername);
    $cookie = @file_get_contents($cookieFile);

    if (!$cookie) {
        echo "{$Merah}Error: Session cookie not found for user $workerUsername!{$Putih}\n";
        exit; 
    }

    $emPemesanGlobal = $workerEmail; // Use passed email argument
    $chatIdGlobal = $workerChatId;   // Use passed chatid argument
    // Delay will be used in the spam loop
}





// Worker Mode Bypass Logic
// Worker Mode Bypass Logic
if ($isWorker) {
    echo "nomor :$tab\n";
    echo "email :$workerEmail\n";
    echo "\n";
    goto manual_config;
}

manual_config:

//bagian untuk menampilkan list stasiun
$stas = file_get_contents("https://pastebin.com/raw/Fu0Dd5PF");
$stasiunlist = json_decode($stas, true);
usort($stasiunlist, function($a, $b) {
    return strcmp($a['station_name'], $b['station_name']);
});
foreach($stasiunlist as $mer => $station){
    $pjno = strlen($mer);
    $panj = strlen($station["city"]);
    if($panj == null){$panj = 0;
    }$sc = 33-strlen($station["station_name"]);
    if($sc <= 0){$sc = 1;
    }$sp = 25-$panj;
    if($sp <= 0){$sc = 11;
    }$sj = 4-$pjno;
    if($sj <= 0){$sj = 1;}
    echo "[$mer]".str_repeat(" ",$sj)." stasiun ".$Hijau.$station["station_name"].str_repeat(" ",$sc).$Putih." | code: ".$Hijau.$station["station_code"].$Putih.PHP_EOL;
}

//bagian untuk menampilkan jadwal
echo "\n";
echo "\n";
// Validate Station Codes (Lookup from List)
$stKeberangkatan = get_input("Stasiun keberangkatan (Code): ", "station_lookup", true, null, null, null, $stasiunlist);
$stTujuan = get_input("Stasiun tujuan (Code): ", "station_lookup", true, null, null, null, $stasiunlist);

// Helper to find name by code
$fn = function($code) use ($stasiunlist) {
    foreach($stasiunlist as $s) if($s['station_code'] == $code) return $s['station_name'];
    return $code;
};
echo "{$Ungu}Rute: {$fn($stKeberangkatan)} -> {$fn($stTujuan)}{$Putih}\n";

echo "\n";
$tgKeberangkatan = get_input("Tanggal (DD/MM/YYYY) (Contoh: 28/01/2026): ", "date");
$tgKeberangkatan = str_replace("-","/",$tgKeberangkatan); // Just in case, though validator forces slash


$jmDewasa = get_input("Jumlah Dewasa: ", "number", true, 1); // Min 1 required
$jmAnak = get_input("Jumlah Anak: ", "number", false, 0); // Min 0

if (isset($workerDelay) && $workerDelay > 0) {
    echo "{$Putih}Jeda Spam (detik)       :: $Kuning$workerDelay\n";
    $delay = $workerDelay;
} else {
    $delay = get_input("Jeda Spam (detik): ", "number");
    if(!$delay) $delay = 0;
}
echo "\n";

$search = carikereta($stKeberangkatan,$stTujuan,$tgKeberangkatan,$jmDewasa,$jmAnak);

// Fix foreach null crash
if (!$search) {
    echo "{$Merah}Pencarian gagal atau tidak ada jadwal. Kembali ke menu...{$Putih}\n";
    // goto start_spam; // No, maybe exit or retry? 
    // Since in manual config flow, let's just exit or ask to retry.
    // For simplicity in this linear script, let's exit or goto manual_config to retry
    goto manual_config; 
}

foreach($search as $no => $json){
    // ... loop code

	$berangkat = $json['DEP_DATETIME'];$sampai = $json['ARV_DATETIME'];$kereta = $json['TRANSPORTER_NAME'];$kelas = $json['CLASS'] . " " . $json['SUBCLASS'];;$harga = $json['ADULT_FARE'];	$avail = $json['AVB'];
	$ORG = $json['ORG'];$DES = $json['DES'];$VENDOR = $json['VENDOR'];$TRANSPORTER_ID = $json['TRANSPORTER_ID'];$DEP_DATETIME = $json['DEP_DATETIME'];$ARV_DATETIME = $json['ARV_DATETIME'];
	$DEP_DATE = $json['DEP_DATE'];$ARV_DATE = $json['ARV_DATE'];$CLASS = $json['CLASS'];$TRANSPORTER_NO = $json['TRANSPORTER_NO'];$TRANSPORTER_NAME = $json['TRANSPORTER_NAME'];$SUBCLASS = $json['SUBCLASS'];
	$ADULT_FARE = $json['ADULT_FARE'];$ADULT_DISCOUNT = $json['ADULT_DISCOUNT'];$CHILD_FARE = $json['CHILD_FARE'];$CHILD_DISCOUNT = $json['CHILD_DISCOUNT'];$INFANT_FARE = $json['INFANT_FARE'];$INFANT_DISCOUNT = $json['INFANT_DISCOUNT'];
	$AVB = $json['AVB'];$EXCEED_BOOKING_TIME = $json['EXCEED_BOOKING_TIME'];$PROP_SCHEDULE_ID = $json['PROP_SCHEDULE_ID'];$CLASS_ID = $json['CLASS_ID'];$ORG_ID = $json['ORG_ID'];$DES_ID = $json['DES_ID'];
	$TRIP_ID = $json['TRIP_ID'];$TRIP_DATE = $json['TRIP_DATE'];$DEP_DATE_2 = $json['DEP_DATE_2'];$gabungan = "$kereta ($kelas)";$bsampai = "$berangkat > $sampai";
	$pj_no = strlen($no);$pj_transporter_no = strlen($TRANSPORTER_NO);$pj_kelas = strlen($gabungan);$pj_berangkat = strlen($berangkat);$pj_sampai = strlen($bsampai);$pj_harga = strlen($harga);
	$p_no = 5 - $pj_no;
	if($p_no <= 0){$p_no = 1;}
	$p_transporter_no = 8 - $pj_transporter_no;
	if($p_transporter_no <= 0){$p_transporter_no = 1;}
	$p_kelas = 35 - $pj_kelas;
	if($p_kelas <= 0){$p_kelas = 1;}
	$p_berangkat = 10 - $pj_berangkat;
	if($p_berangkat <= 0){$p_berangkat = 1;}
	$p_sampai = 10 - $pj_sampai;
	if($p_sampai <= 0){$p_sampai = 1;}
	$p_harga = 7 - $pj_harga;
	if($p_harga <= 0){$p_harga = 1;}
	if($avail == 0){$wr = $Merah;}else{$wr = $Hijau;}

	echo "{$Putih}[$no]".str_repeat(" ",$p_no).$wr;
	echo "[$TRANSPORTER_NO]".str_repeat(" ",$p_transporter_no);
	echo "$gabungan".str_repeat(" ",$p_kelas);
	echo "$Putih|$wr $bsampai".str_repeat(" ",$p_sampai);
	echo "$Putih|$wr $harga".str_repeat(" ",$p_harga);
	echo "$Putih|$wr $avail\n";
} 

echo "\n{$Putih}Pilih Kereta        ::$Kuning ";
$plKereta = trim(fgets(STDIN));
$json = $search[$plKereta];

$ORG = $json['ORG'];$DES = $json['DES'];$VENDOR = $json['VENDOR'];$TRANSPORTER_ID = $json['TRANSPORTER_ID'];$DEP_DATETIME = $json['DEP_DATETIME'];$ARV_DATETIME = $json['ARV_DATETIME'];
$DEP_DATE = $json['DEP_DATE'];$ARV_DATE = $json['ARV_DATE'];$CLASS = $json['CLASS'];$TRANSPORTER_NO = $json['TRANSPORTER_NO'];$TRANSPORTER_NAME = $json['TRANSPORTER_NAME'];
$SUBCLASS = $json['SUBCLASS'];$ADULT_FARE = $json['ADULT_FARE'];$ADULT_DISCOUNT = $json['ADULT_DISCOUNT'];$CHILD_FARE = $json['CHILD_FARE'];$CHILD_DISCOUNT = $json['CHILD_DISCOUNT'];
$INFANT_FARE = $json['INFANT_FARE'];$INFANT_DISCOUNT = $json['INFANT_DISCOUNT'];$AVB = $json['AVB'];$EXCEED_BOOKING_TIME = $json['EXCEED_BOOKING_TIME'];$PROP_SCHEDULE_ID = $json['PROP_SCHEDULE_ID'];
$CLASS_ID = $json['CLASS_ID'];$ORG_ID = $json['ORG_ID'];$DES_ID = $json['DES_ID'];$TRIP_ID = $json['TRIP_ID'];$TRIP_DATE = $json['TRIP_DATE'];$DEP_DATE_2 = $json['DEP_DATE_2'];

//formulir data diri
$nmbasic = Fungsi::nama();
$nmPemesan = $nmbasic;
$hpPemesan = "081".rand(100000000,999999999);
$nmbasic = Fungsi::nama();
$nmPemesan = $nmbasic;
$hpPemesan = "081".rand(100000000,999999999);
// $emPemesan = file_get_contents("EMAIL_{$tab}"); // Legacy
$emPemesan = $emPemesanGlobal ?? "botolbarokah@gmail.com"; // Use account's email

echo "{$Putih}Nama Pemesan        :: $Kuning".$nmPemesan.PHP_EOL;
echo "{$Putih}Phone Pemesan       :: $Kuning".$hpPemesan.PHP_EOL;
echo "{$Putih}Email Pemesan       :: $Kuning".$emPemesan.PHP_EOL;
echo "\n";

$passengers = [];
for($dws = 0; $dws < $jmDewasa; $dws++){
    $num = $dws + 1;
	$nmPenumpangd = get_input("Nama Penumpang Dewasa $num: ", "alpha_space");
	$nikPenumpangd = get_input("NIK Penumpang Dewasa $num: ", "nik"); // Strict 16 digits
	echo "\n";
    $passengers['adult'][] = ['name' => $nmPenumpangd, 'identity' => $nikPenumpangd]; // Save for JSON

	$op=fopen("{$tab}dewasa.txt","w"); // Use w to overwrite
    fputs($op,"dataPassenger[adult][$dws][name]=$nmPenumpangd&dataPassenger[adult][$dws][identity]=$nikPenumpangd&dataPassenger[adult][$dws][saveMember]=0&dataPassenger[adult][$dws][idType]=KTP&");
    fclose($op);
}
if($jmAnak > 0){
	for($ank = 0; $ank < $jmAnak; $ank++){
        $num = $ank + 1;
		$nmPenumpanga = get_input("Nama Anak $num: ", "alpha_space");
		$nikPenumpanga = get_input("NIK Anak $num: ", "nik");
		echo "\n";
        $passengers['infant'][] = ['name' => $nmPenumpanga, 'identity' => $nikPenumpanga]; // Save for JSON

		$op=fopen("{$tab}anak.txt","w"); // Use w to overwrite
    	fputs($op,"dataPassenger[infant][$ank][name]=$nmPenumpanga&dataPassenger[infant][$ank][identity]=$nikPenumpanga&dataPassenger[infant][$ank][saveMember]=0&dataPassenger[infant][$ank][idType]=KTP&");
    	fclose($op);
	}
}

// SAVE CONFIG if running as worker manually
// Config saving removed as per request to keep worker clean

$dwasa = file_get_contents("{$tab}dewasa.txt");
$anakk = @file_get_contents("{$tab}anak.txt") ?? ''; // Suppress error if file doesn't exist



start_spam:
//startbot

echo "{$Putih}[".date("H:i:s")."] info  : pemesan $Hijau$nmPemesan$Putih | $Hijau$hpPemesan$Putih\n\n";

for($spam = 1; $spam >= 1; $spam++){

    if($spam % 9 == 0){
	    $nmPemesan = Fungsi::nama();
	    $hpPemesan = "081".rand(100000000,999999999);
	    echo "$Putih\n[".date("H:i:s")."] info  : pemesan $Hijau$nmPemesan$Putih | $Hijau$hpPemesan$Putih\n\n";
    }

    if($delay > 0) usleep((int)($delay * 1000000)); // delay in microseconds (converted from seconds)

    // Construct Passenger Payload (Robust)
    if (isset($passengers) && is_array($passengers)) {
        $pData = ['dataPassenger' => []];
        if (isset($passengers['adult'])) {
            foreach ($passengers['adult'] as $idx => $p) {
                $pData['dataPassenger']['adult'][$idx] = [
                    'name' => $p['name'],
                    'identity' => $p['identity'],
                    'saveMember' => 0,
                    'idType' => 'KTP'
                ];
            }
        }
        if (isset($passengers['infant'])) {
            foreach ($passengers['infant'] as $idx => $p) {
                $pData['dataPassenger']['infant'][$idx] = [
                    'name' => $p['name'],
                    'identity' => $p['identity'],
                    'saveMember' => 0,
                    'idType' => 'KTP'
                ];
            }
        }
        $passengerPayload = urldecode(http_build_query($pData, '', '&', PHP_QUERY_RFC3986));
    } else {
        // Fallback for Manual Legacy Mode
        $passengerPayload = str_replace(["\r\n", "\r", "\n"], "", $dwasa . $anakk);
    }

    $payload = "dataSchedule[0][11]=true&dataSchedule[0][ORG]=$ORG&dataSchedule[0][DES]=$DES&dataSchedule[0][VENDOR]=$VENDOR&dataSchedule[0][TRANSPORTER_ID]=$TRANSPORTER_ID&dataSchedule[0][DEP_DATETIME]=$DEP_DATETIME&dataSchedule[0][ARV_DATETIME]=$ARV_DATETIME&dataSchedule[0][DEP_DATE]=$DEP_DATE&dataSchedule[0][ARV_DATE]=$ARV_DATE&dataSchedule[0][CLASS]=$CLASS&dataSchedule[0][TRANSPORTER_NO]=$TRANSPORTER_NO&dataSchedule[0][TRANSPORTER_NAME]=$TRANSPORTER_NAME&dataSchedule[0][SUBCLASS]=$SUBCLASS&dataSchedule[0][ADULT_FARE]=$ADULT_FARE&dataSchedule[0][ADULT_DISCOUNT]=$ADULT_DISCOUNT&dataSchedule[0][CHILD_FARE]=$CHILD_FARE&dataSchedule[0][CHILD_DISCOUNT]=$CHILD_DISCOUNT&dataSchedule[0][INFANT_FARE]=$INFANT_FARE&dataSchedule[0][INFANT_DISCOUNT]=$INFANT_DISCOUNT&dataSchedule[0][AVB]=$AVB&dataSchedule[0][EXCEED_BOOKING_TIME]=$EXCEED_BOOKING_TIME&dataSchedule[0][PROP_SCHEDULE_ID]=$PROP_SCHEDULE_ID&dataSchedule[0][CLASS_ID]=$CLASS_ID&dataSchedule[0][ORG_ID]=$ORG_ID&dataSchedule[0][DES_ID]=$DES_ID&dataSchedule[0][TRIP_ID]=$TRIP_ID&dataSchedule[0][TRIP_DATE]=$TRIP_DATE&dataSchedule[0][DEP_DATE_2]=$DEP_DATE_2&dataCaller[title]=Mr.&dataCaller[name]=$nmPemesan&dataCaller[phone]=$hpPemesan&dataCaller[email]=$emPemesan&dataCaller[saveMember]=0&$passengerPayload&captchaResponse=6LeZfY0UAAAAAJx9ydrLBlRh-NjlWNxFntsWjPus";

    // Clean any remaining newlines just in case
    $payload = str_replace(["\r\n", "\r", "\n"], "", $payload);

	$order = Fungsi::curl2(headers(true,$cookie),"$host/transaction/booking-rail/insert-booking",false,customUrlEncode($payload));
	$parsedOrder = Fungsi::parse($order);

    // Debugging: Check if response is valid JSON or HTML error
    if (!$parsedOrder) {
        echo "{$Putih}[".date("H:i:s")."] status:$Merah Response Invalid/Null! Raw: ".substr($order, 0, 50)."...$Putih\n";
        continue;
    }

	$code = isset($parsedOrder['code']) ? $parsedOrder['code'] : null;
	$available = $parsedOrder['errStr'] ?? ''; // Fix potential null
	if($available == 'No Seat Available'){
		echo "{$Putih}[".date("H:i:s")."] status:$Merah Tidak ada kursi tersedia,mengulang spam$Putih\n";
		sleep(1); // Default wait 1s if full
		continue;
	}elseif(isset($parsedOrder['errNum']) && $parsedOrder['errNum'] == 10){
        echo "{$Putih}[".date("H:i:s")."] status:{$Kuning} Limit API GDS (500 req/min)! Menunggu 125 detik...{$Putih}\n";
        Fungsi::timer(125); // Use Fungsi::timer for countdown visual if available, or just sleep
        continue;
    }elseif(strpos($order, "Maximum booking per minute reached") !== false){
        echo "{$Putih}[".date("H:i:s")."] status:$Kuning Rate Limit Server! Cooling down 10s...$Putih\n";
        sleep(10);
        continue;
    }elseif($available == 'Tidak dapat melakukan booking pada jadwal ini, karena anda terdeteksi melakukan booking dengan tidak normal.'){
		echo "{$Putih}[".date("H:i:s")."] status:$Kuning terdeteksi melakukan booking dengan tidak normal,Mengganti data ...$Putih\n";
		$nmPemesan = Fungsi::nama();
		$hpPemesan = "081".rand(100000000,999999999);
		echo "{$Putih}[".date("H:i:s")."] info  : pemesan $Hijau$nmPemesan$Putih | $Hijau$hpPemesan$Putih\n";
		continue;
	}
	if($code){
		$bookingcode = bookingcode($code);
		$asl = $ORG;
		$tju = $DES;
		$br = $DEP_DATETIME;
		$pl = $ARV_DATETIME;
		$kr = $TRANSPORTER_NAME." (".$CLASS." ".$SUBCLASS.")";

		$pem = Fungsi::explo('[name]=','&data',$dwasa);
		$nik = Fungsi::explo('[identity]=','&data',$dwasa);


		$waktu_sekarang = strtotime('+30 minutes');
		$waktu_format = date('d F \p\u\k\u\l H:i', $waktu_sekarang);

        // Reconstruct Passenger List for Telegram
        $passengerList = "";
        if (isset($passengers['adult'])) {
            foreach ($passengers['adult'] as $p) {
                $passengerList .= " - " . $p['identity'] . " | " . $p['name'] . "\n";
            }
        }
        if (isset($passengers['infant'])) {
            foreach ($passengers['infant'] as $p) {
                $passengerList .= " - " . $p['identity'] . " | " . $p['name'] . " (Infant)\n";
            }
        }

        // V4 Notification Format
        $pesan = "NOTIFIKASI WORKER $tab\n" .
                 "GDS CODE: $code\n" .
                 "kode booking: $bookingcode\n" .
                 "Kereta: $kr\n" .
                 "Berangkat: $br\n" .
                 "Sampai: $pl\n" .
                 "Harga per tiket: $ADULT_FARE\n" .
                 "Trip: $asl-$tju\n" .
                 "Passengers:\n" .
                 $passengerList . "\n" .
                 "Expired: $waktu_format";

		echo $Putih."[".date("H:i:s")."] Booking Success\n";
		echo "[".date("H:i:s")."] Booking Code : $Hijau$bookingcode\n\n";
		echo "{$Putih}Kereta       : $Kuning$kr\n";
		echo "{$Putih}Pemesan      : $Kuning$nmPemesan\n\n";
		echo "{$Putih}Passengers   : \n$Kuning$passengerList\n";
		
        sendMessageToTelegram($chatIdGlobal ?? '', $pesan); // Use account's chatId
		break;
	}else{
		echo "{$Putih}[".date("H:i:s")."] Booking Code kosong (error) response => $Merah".$order.$Putih;
		continue;
	}
}

//all function

function getCsrfToken() {
    global $host;
    $response = Fungsi::curl(headers(false), "$host/login", false);
    $head = base64_decode($response['head']);
    $body = base64_decode($response['body']);
    
    $cookie = @Fungsi::explo("Set-Cookie: GDS=",";",$head);
    $csrf = @Fungsi::explo('name="csrf-token" content="','"',$body);
    
    return ['cookie' => $cookie, 'token' => $csrf];
}

function headers($xml = 0,$cookie = 0,$csrf = 0){
	if($cookie){
		$headers[] = "Cookie: GDS=$cookie;";
	}
	if($xml){
		$headers[] = "X-Requested-With: XMLHttpRequest";
	}
	$headers[] = "Accept-Language: en-US,en;q=0.9";
	$headers[] = "User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/129.0.6668.71 Safari/537.36";
	$headers[] = "Connection: keep-alive";
	$headers[] = "Content-Type: application/x-www-form-urlencoded; charset=UTF-8";
    if($csrf){
        $headers[] = "X-CSRF-Token: $csrf";
    }

	return $headers;
}
function signin($username,$password, $retry = 0){
	global $Putih,$Hijau,$Merah,$Kuning,$tab;
	global $host;

    if ($retry > 3) {
        echo "{$Merah}Gagal login setelah 3x percobaan. Silakan coba lagi nanti manual.{$Putih}\n";
        exit;
    }

    // Get CSRF Token first
    $csrfData = getCsrfToken();
    $csrfToken = $csrfData['token'];
    $initialCookie = $csrfData['cookie'];

	$request = Fungsi::curl(headers(true,$initialCookie,$csrfToken),"$host/login/login",false,"username=$username&password=$password");
	$head = base64_decode($request['head']);
	$body = base64_decode($request['body']);
	$parsedBody = Fungsi::parse($body);
	
	// Extract cookie from the response (update if changed)
	$cookie = @Fungsi::explo("Set-Cookie: GDS=",";",$head);
    if(!$cookie) $cookie = $initialCookie;
	
	if(isset($parsedBody['errNum']) && $parsedBody['errNum'] == 999) {
		echo "{$Kuning}OTP Diperlukan! Cek email/HP anda.{$Putih}\n";
		$otpCode = get_input("Masukkan Kode OTP: ", "number");
		
		// Use the cookie from the first response for the OTP request
		$reqOtp = Fungsi::curl(headers(true, $cookie, $csrfToken),"$host/login/check-otp",false,"username=$username&password=$password&otp=$otpCode");
		$head = base64_decode($reqOtp['head']);
		$body = base64_decode($reqOtp['body']);
		$parsedBody = Fungsi::parse($body);
		
		// Update cookie if a new one is set
		$newCookie = @Fungsi::explo("Set-Cookie: GDS=",";",$head);
		if($newCookie) $cookie = $newCookie;
	}

	// Extract User ID if available, otherwise default if successful
	$userId = @$parsedBody['result']['USER_ID'];
	$errNum = $parsedBody['errNum'] ?? -1;
	
	// Handle Error 333: Active from another session
    if ($errNum == 333) {
        $stuckCookie = @Fungsi::explo("Set-Cookie: GDS=",";",$head);
        // Use either the new cookie or the initial one (sometimes server needs initial csrf to logout)
        $logoutCookie = $stuckCookie ? $stuckCookie : $initialCookie;
        
        echo "{$Kuning}Akun nyangkut (Sesi Aktif). Mencoba force logout...{$Putih}\n";
        
        // Pass CSRF token to signout
        signout($logoutCookie, $csrfToken); 
        
        sleep(2);
        echo "{$Hijau}Retry login... (" . ($retry+1) . "){$Putih}\n";
        return signin($username, $password, $retry + 1); // Recursive Retry
    }

	// If errNum is 0, it's a success regardless of USER_ID presence
	if($errNum !== 0 && $userId == null){
	if($errNum !== 0 && $userId == null){
		echo "{$Putih}login error,log => ".$Merah.json_encode($parsedBody).$Putih.PHP_EOL;
        // Debugging: Print raw body to see what happened
        echo "Raw Body: " . substr($body, 0, 500) . "\n"; 
		exit;
	}
	}
	
	if ($userId == null) $userId = "Authenticated (OTP)";

	// file_put_contents("lastcookie_{$tab}",$cookie); // Legacy
    // Cookie is now managed by caller/shared file

	echo "{$Putih}login sebagai:$Hijau $userId\n";
	echo "{$Putih}login token  :$Hijau $cookie\n\n";
	
	return Fungsi::pretty(["userId" => $userId, "cookie" => $cookie]);
}

function carikereta($stKeberangkatan,$stTujuan,$tgKeberangkatan,$jmDewasa,$jmAnak){
	global $host,$cookie,$Putih,$Merah,$Kuning,$Hijau;
    
    // Fetch CSRF Token for Search
    $csrfData = getCsrfToken();
    $csrfToken = $csrfData['token'];
    $initialCookie = $csrfData['cookie'];
    if(!$cookie) $cookie = $initialCookie;

    // Use ORIGINAL DD/MM/YYYY format
    $payload = "origin=$stKeberangkatan&destination=$stTujuan&departureDate=$tgKeberangkatan&returnDate=&returnStatus=0&adultQuantity=$jmDewasa&infantQuantity=$jmAnak";

	$request = Fungsi::curl2(headers(true,$cookie,$csrfToken),"$host/transaction/booking-rail/get-rails",false, $payload);
    
    // Debugging API Response
    $parsedData = Fungsi::parse($request);

    // CRITICAL FIX: Distinguish between Valid Error (errNum=1) and Session Failure
    if (!$parsedData) {
        echo "{$Putih}[API ERROR] Response Raw/Null (Non-JSON).{$Putih}\n";
        file_put_contents('search_error_rails.log', $request);
        return null;
    }

    // Check for Logic Errors (e.g. Empty Params)
    if (isset($parsedData['errNum']) && $parsedData['errNum'] != 0) {
        echo "{$Merah}Gagal Cari Kereta: " . json_encode($parsedData['errStr']) . "{$Putih}\n";
        file_put_contents('search_error_rails.log', $request);
        return null;
    }

    if (!isset($parsedData['data']) || empty($parsedData['data'])) {
        echo "{$Putih}Data Kereta Kosong/Habis.{$Putih}\n";
        return null;
    }

	$transporterId = $parsedData['data'][0]['ID'];
	if($transporterId == null){
		file_put_contents('search_error_rails.log',$request);
		echo "{$Merah}transporterId tidak ditemukan,script dihentikan untuk mencegah error,log tersimpan di search_error_rails.log$Putih\n";
		exit;
	}

    // Second Call: Get Schedule
    $payload2 = "origin=$stKeberangkatan&destination=$stTujuan&departureDate=$tgKeberangkatan&adultQuantity=$jmDewasa&infantQuantity=$jmAnak&transporterId=$transporterId";

	$request = Fungsi::curl2(headers(true,$cookie,$csrfToken),"$host/transaction/booking-rail/get-schedule-from-rail",false, $payload2);
	$json = Fungsi::parse($request);
	$errortest = isset($json['errStr']) ? $json['errStr'] : null;
	if($errortest != null){
		echo "{$Putih}Error :$Merah $errortest\n";
        file_put_contents('search_error_schedule.log', $request);
		return null;
	}
	return $json['schedule'];
}

function bookingcode($code){
	global $host,$cookie;
	$request = Fungsi::curl2(headers(true,$cookie),"$host/transaction/booking-rail/search-route",false,"sort=id&order=asc&offset=0&limit=10&gdsBookCode=$code");
	$json = Fungsi::parse($request)['data'][0];
    $booking = $json['BOOK_CODE'] ?? Fungsi::parse($request)['errStr'];
    
    return $booking;
}

function customUrlEncode($urlString) {
    $urlString = preg_replace('/\[/','%5B', $urlString);
    $urlString = preg_replace('/\]/','%5D', $urlString);

    $pairs = explode('&', $urlString);
    $encodedPairs = [];

    foreach ($pairs as $pair) {
        $parts = explode('=', $pair, 2);
        if (count($parts) === 2) {
            $key = $parts[0];
            $value = rawurlencode($parts[1]);
            $encodedPairs[] = $key . '=' . $value;
        } else {
            $encodedPairs[] = $parts[0];
        }
    }
    return implode('&', $encodedPairs);
}

function signout($cookie, $csrf = null){
	global $host;
    // Use headers(true) to send "X-Requested-With: XMLHttpRequest"
    // Pass non-null data to force POST (e.g. "_method=POST" or just dummy data)
	Fungsi::curl(headers(true,$cookie, $csrf),"$host/login/logout",false,"_method=POST");

	echo "permintaan logout telah dikirim\n";
}

function getBalance($cookie){
	global $host;
	$request = Fungsi::curl2(headers(null,$cookie),"$host/company/get-balance",false);
	file_put_contents('getBalance.log',$request);
    
    // Check if JSON
    $json = Fungsi::parse($request);
    if (!$json || !isset($json['data'][0]['BALANCE'])) return null;

	$balance = $json['data'][0]['BALANCE'];
	return $balance;
}

function sendMessageToTelegram($chat_id, $message) {
    $bot_token = '7029497078:AAEitqHNlHl6N3k-PkwdVeoR1fKrcq0MzeY';
    $url = "https://api.telegram.org/bot$bot_token/sendMessage";
    $data = [
        'chat_id' => $chat_id,
        'text' => $message
    ];

    $ch = curl_init();

    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
    $response = curl_exec($ch);
    if (curl_errno($ch)) {
        echo 'Error:' . curl_error($ch);
    }
    curl_close($ch);
    return $response;
}