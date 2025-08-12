<?php
    $server_ip = $_SERVER['SERVER_ADDR'];
    echo "<p>$server_ip</p>";
    error_reporting(E_ALL);
    ini_set('display_errors', 1);

    $session = true;
    
    if( session_status() === PHP_SESSION_DISABLED  )
        $session = false;
    elseif( session_status() !== PHP_SESSION_ACTIVE ){
        session_start();

        if (!isset($_SESSION['LOGIN_AVVENUTO'])) $_SESSION['LOGIN_AVVENUTO'] = false;
        if (!isset($_SESSION['CREDIT'])) $_SESSION['CREDIT'] = 0;
        if (!isset($_SESSION['ARTIGIANO'])) $_SESSION['ARTIGIANO'] = false;

        // 🔹 BLOCCO LOGOUT (prima di qualsiasi HTML)
        if (isset($_POST['logout'])) {
            if (isset($_COOKIE['nick'])) setcookie('nick', '', time() - 3600, '/');
            if (isset($_COOKIE['pwd']))  setcookie('pwd',  '', time() - 3600, '/');

            unset($_SESSION['NICK'], $_SESSION['ARTIGIANO'], $_SESSION['CREDIT'], $_SESSION['loginAvvenuto']);

            setcookie(session_name(), '', time() - 42000, '/');

            header("Location: " . $_SERVER['PHP_SELF']);
            exit;
        }

        



    }
?>

<!doctype html>

<html lang="it">
    <head>
        <meta charset="utf-8" />
        <title>REGISTRAZONE SITO</title>
        <meta name="author" content="Munteanu Flavius George">
        <meta name="description" content="Piattaforma web per connettere aziende che scartano materiali con artigiani e designer sostenibili. Un progetto per il riuso responsabile e l'economia circolare.">
        <meta name="keywords" content="riciclo, sostenibilità, materiali scartati, artigiani, designer, economia circolare, aziende, PHP, Politecnico di Torino">
        <link rel="next" href="">
        <link rel="stylesheet" type="text/css" href="sito_style.css">
        <script defer src="functions.js"></script>
        <link rel="icon" type="image/png" href="img/sitoFavIcon.png">
    </head>

    <body>

        <nav class="navbar">
            <div class="nav-left">
                <ul class="nav-menu">
                    <li><a href="home.php">HOME</a></li>
                    <li><a href="lista.php">LISTA</a></li>
                    <li><a href="offerta.php">OFFERTA</a></li>
                    <li><a href="domanda.php">DOMANDA</a></li>
                    <li><a href="registra.php">REGISTRA</a></li>
                    <li>
                        <a href="login.php" 
                            <?php if (isset($_SESSION['NICK'])) echo 'class="disabled-link"'; ?>> LOGIN
                        </a>
                    </li>

                    <?php if (isset($_SESSION['NICK'])): ?>
                        <li>
                            <form method="POST" style="display:inline;">
                                <button type="submit" name="logout" class="logout-btn">LOGOUT</button>
                            </form>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>

            <div class="user-info">
                <?php
                    if (isset($_SESSION['NICK'])) {
                        $utente = htmlspecialchars($_SESSION['NICK']);
                        echo "<p>Utente: <strong>$utente</strong>";

                        // Mostra il saldo solo se è artigiano
                        if (isset($_SESSION['ARTIGIANO']) && $_SESSION['ARTIGIANO'] == true) {
                            $saldo = number_format($_SESSION['CREDIT'], 2, ',', '.');
                            echo "<br>Saldo: <strong>{$saldo} €</strong>";
                        }

                        echo "</p>";
                    } else {
                        echo "<p>Utente: <strong>non loggato</strong><br>Saldo: <strong>0 €</strong></p>";
                    }
                ?>
            </div>
        </nav>


        <main>

            <?php
                $successo = false;
                $errore = false;
                $errDB = false;

                //CONTROLLI PER I FORM AZIENDA E ARTIGIANO
                if ( $_SERVER["REQUEST_METHOD"] === "GET" && isset($_REQUEST['ragioneAzienda']) && isset($_REQUEST['indirizzoAzienda']) 
                    && isset($_REQUEST['usernameAzienda']) && isset($_REQUEST['passwordAzienda']) ){

                    $artigianoBool = 0;

                    $ragioneAz = trim($_REQUEST['ragioneAzienda']);
                    $indirizzoAz = trim($_REQUEST['indirizzoAzienda']);
                    $usernameAz = trim($_REQUEST['usernameAzienda']);
                    $passwordAz = trim($_REQUEST['passwordAzienda']);

                    $regRagione = '/^\p{Lu}[\p{L}0-9 &]{0,29}$/u';
                    $regIndirizzo = '/^(Via|Corso) [A-Za-zÀ-ÖØ-öø-ÿ\s\']+ [1-9]\d{0,2}, [A-ZÀ-ÖØ-Ý][a-zà-öø-ÿ]+$/';
                    $regUsername = '/^[A-Z][A-Za-z\d\-_]{3,9}$/';
                    $regPassword = '/^(?=.*[\d])(?=.*[A-Z])(?=.*[a-z])((?=.*[\.;+=]))[A-Za-z\d\.;+=]{8,16}$/';

                    if(!preg_match($regRagione,$ragioneAz)){
                        echo "<p class=\"erroreRegistrazione\">ERRORE - FORMATO RAGIONE SOCIALE SBAGLIATO!</p>";
                        $errore = true;
                    }

                    if(!preg_match($regIndirizzo,$indirizzoAz)){
                        echo "<p class=\"erroreRegistrazione\">ERRORE - FORMATO INDIRIZZO SBAGLIATO!</p>";
                        $errore = true;
                    }

                    if(!preg_match($regUsername,$usernameAz)){
                        echo "<p class=\"erroreRegistrazione\">ERRORE - FORMATO USERNAME SBAGLIATO!</p>";
                        $errore = true;
                    }
                    
                    if(!preg_match($regPassword,$passwordAz)){
                        echo "<p class=\"erroreRegistrazione\">ERRORE - FORMATO PASSWORD SBAGLIATO!</p>";
                        $errore = true;
                    }   

                    if($errore) {
                        echo "<p>TORNA ALLA <a href=\"registra.php\">PAGINA DI REGISTRAZIONE</a> <p>";
                    }
                    
                    if ($errore == false){

                        $server_ip = $_SERVER['SERVER_ADDR'];
                        echo "<p>$server_ip</p>";
                        // Se il server è in locale (IPv6 o IPv4), usa 'localhost'
                        $host = ($server_ip === '::1' || $server_ip === '127.0.0.1') ? 'localhost' : $server_ip;
                        $con = mysqli_connect($host, "modificatore", "Str0ng#Admin9", "eco_scambio");

                        if (mysqli_connect_errno()) {
                            echo "<p>Errore connessione al DBMS: ".mysqli_connect_error()."</p>\n";
                        }else{  
                            // Controlla se lo username è già presente

                            //Prepara una query parametrica. Il ? è un segnaposto: ci andrai a 
                            //mettere lo username dopo in modo sicuro (così eviti SQL injection).
                            $query_verificaAz = "SELECT ID FROM UTENTI WHERE NICK = ?";
                            //Prepara la query con la connessione $con. Questo genera un prepared statement, 
                            //cioè un oggetto $stmt_verificaAz pronto per ricevere i dati da usare nel ?
                            $stmt_verificaAz = mysqli_prepare($con, $query_verificaAz);

                            //Qui bindi (colleghi) il valore vero al ?.
                            mysqli_stmt_bind_param($stmt_verificaAz, "s", $usernameAz); 
                            //👉 Esegue la query vera e propria, ora che ha i valori.
                            mysqli_stmt_execute($stmt_verificaAz);
                            //Serve per recuperare i risultati e poterli usare con mysqli_stmt_num_rows().
                            // Senza questa riga, la riga successiva non funzionerebbe.
                            mysqli_stmt_store_result($stmt_verificaAz);

                            //Conta quante righe ha prodotto la query. Se c'è almeno una riga, allora quello username esiste già → errore.
                            if (mysqli_stmt_num_rows($stmt_verificaAz) > 0) {
                                echo "<p class=\"erroreRegistrazione\">ERRORE - USERNAME GIÀ ESISTENTE! Scegli un altro username.</p>";
                                echo "<p>TORNA ALLA <a href=\"registra.php\">PAGINA DI REGISTRAZIONE</a> <p>";
                                // Mostra messaggi, chiude tutto e usa return per uscire immediatamente dal codice PHP e non eseguire l’inserimento
                                $errore = true;
                                mysqli_stmt_close($stmt_verificaAz);
                                mysqli_close($con);
                                return; // Blocca l'esecuzione
                            }
                            mysqli_stmt_close($stmt_verificaAz);
 

                            $query = "INSERT INTO UTENTI(NICK,PASSWORD ,ARTIGIANO) VALUES (?,?,?)";
                            $stmt = mysqli_prepare($con,$query);
                            mysqli_stmt_bind_param($stmt, "ssi", $usernameAz, $passwordAz, $artigianoBool);
                            $result = mysqli_stmt_execute($stmt);

                            if(!$result){
                                echo "<p>ERRORE INSERIMENTO UTENTE NELLA TABELLA \"UTENTI\" ".mysqli_error($con)."</p>\n";
                            }else{
                                //Funziona solo quando:

                                //1)Hai appena eseguito una query INSERT su una tabella con una colonna AUTO_INCREMENT.
                                //2)La tabella (in questo caso UTENTI) ha un campo ID definito come chiave primaria auto-incrementale.

                                //Restituisce il valore dell’ultimo campo AUTO_INCREMENT
                                //generato automaticamente da MySQL per quella connessione ($con)

                                // OTTIENI L'ID appena generato
                                $idUtente = mysqli_insert_id($con);
                                
                                // (PER DEBUG)
                                echo "<p>ID utente generato: $idUtente</p>";


                                // SECONDO INSERIMENTO NELLA TABELLA DATI_AZIENDE
                                $query2 = "INSERT INTO DATI_AZIENDE (ID_UTENTE, RAGIONE, ADDRESS2) VALUES (?, ?, ?)";
                                $stmt2 = mysqli_prepare($con, $query2);
                                mysqli_stmt_bind_param($stmt2, "iss", $idUtente, $ragioneAz, $indirizzoAz);
                                $res2 = mysqli_stmt_execute($stmt2);

                                if (!$res2) {
                                    echo "<p>ERRORE INSERIMENTO UTENTE NELLA TABELLA \"DATI_AZIENDE\"" . mysqli_error($con) . "</p>\n";
                                }else {
                                    echo "<h2>Dati inseriti con successo!</h2>";   
                                    echo "<p class=\"successoRegistrazione\">CARO $ragioneAz, LA TUA ISCRIZIONE &Egrave; ANDATA A BUON FINE!! </p>";
                                    echo "<p class=\"successoRegistrazione\">IL TUO INDIRIZZO &Egrave; $indirizzoAz</p>";
                                    echo "<p class=\"successoRegistrazione\">ISCRITTO CON USERNAME -> $usernameAz</p>";
                                    echo "<p class=\"successoRegistrazione\">LA TUA PASSWORD CONTIENE " . strlen($passwordAz) . " caratteri</p>";
                                    echo "<p>TORNA ALLA <a href=\"home.php\">HOME PAGE </a></p>";

                                    $successo = true;
                                    mysqli_stmt_close($stmt2);
                                }

                                mysqli_stmt_close($stmt);

                            }

                        }

                        mysqli_close($con);

                    }




                //CONTROLLI FORM ARTIGIANO   
                }else if($_SERVER["REQUEST_METHOD"] === "GET" && isset($_REQUEST['nomeArtigiano']) && isset($_REQUEST['cognomeArtigiano']) 
                    && isset($_REQUEST['dataNascitaArtigiano']) && isset($_REQUEST['creditoArtigiano']) && isset($_REQUEST['indirizzoArtigiano']) 
                    && isset($_REQUEST['usernameArtigiano']) && isset($_REQUEST['passwordArtigiano'])){

                    $artigianoBool = 1;

                    $nome = trim($_REQUEST['nomeArtigiano']);
                    //Questo riduce tutti i multipli spazi interni a uno solo, utile se uno scrive per errore Dell' Ateneo.
                    $cognome = preg_replace('/\s+/', ' ', trim($_REQUEST['cognomeArtigiano']));
                    $dataNascita = trim($_REQUEST['dataNascitaArtigiano']);
                    $credito = trim($_REQUEST['creditoArtigiano']);
                    $indirizzo = trim($_REQUEST['indirizzoArtigiano']);
                    $username = trim($_REQUEST['usernameArtigiano']);
                    $password = trim($_REQUEST['passwordArtigiano']);


                    $regNome = '/^[A-Z][\sA-Za-z]{3,13}$/';
                    $regCognome = '/^(?=.*[A-Z])[A-Za-zÀ-ÖØ-öø-ÿ\s\']{4,16}$/';
                    $regDataNascita  = '/^\d{4}-(0?[1-9]|1[0-2])-(0?[1-9]|[12]\d|3[01])$/';
                    $regCredito = '/^(0|[1-9]\d*)\.\d[05]$/';                 
                    $regIndirizzo = '/^(Via|Corso) [A-Za-zÀ-ÖØ-öø-ÿ\s\']+ [1-9]\d{0,2}, [A-ZÀ-ÖØ-Ý][a-zà-öø-ÿ]+$/';
                    $regUsername = '/^[A-Z][A-Za-z\d\-_]{3,9}$/';
                    $regPassword = '/^(?=.*[\d])(?=.*[A-Z])(?=.*[a-z])((?=.*[\.;+=]))[A-Za-z\d\.;+=]{8,16}$/';

                    if (!preg_match($regNome, $nome)) {
                    echo "<p class=\"erroreRegistrazione\">ERRORE - FORMATO NOME NON VALIDO!</p>";
                    $errore = true;
                    }

                    if (!preg_match($regCognome, $cognome)) {
                        echo "<p class=\"erroreRegistrazione\">ERRORE - FORMATO COGNOME NON VALIDO!</p>";
                        $errore = true;
                    }

                    if (!preg_match($regDataNascita, $dataNascita)) {
                        echo "<p class=\"erroreRegistrazione\">ERRORE - FORMATO DATA DI NASCITA NON VALIDO!</p>";
                        $errore = true;
                    }

                    if (!preg_match($regCredito, $credito)) {
                        echo "<p class=\"erroreRegistrazione\">ERRORE - FORMATO CREDITO NON VALIDO!</p>";
                        $errore = true;
                    }

                    if (!preg_match($regIndirizzo, $indirizzo)) {
                        echo "<p class=\"erroreRegistrazione\">ERRORE - FORMATO INDIRIZZO NON VALIDO!</p>";
                        $errore = true;
                    }

                    if (!preg_match($regUsername, $username)) {
                        echo "<p class=\"erroreRegistrazione\">ERRORE - FORMATO USERNAME NON VALIDO!</p>";
                        $errore = true;
                    }

                    if (!preg_match($regPassword, $password)) {
                        echo "<p class=\"erroreRegistrazione\">ERRORE - FORMATO PASSWORD NON VALIDO!</p>";
                        $errore = true;
                    }

                    if($errore) {
                        echo "<p>TORNA ALLA <a href=\"registra.php\">PAGINA DI REGISTRAZIONE</a> <p>";
                    }

                    if ($errore == false){
                        $server_ip = $_SERVER['SERVER_ADDR'];
                        $host = ($server_ip === '::1' || $server_ip === '127.0.0.1') ? 'localhost' : $server_ip;
                        $con = mysqli_connect($host, "modificatore", "Str0ng#Admin9", "eco_scambio");

                        if (mysqli_connect_errno()) {
                            echo "<p>Errore connessione al DBMS: ".mysqli_connect_error()."</p>\n";
                        } else {

                            // Controlla se lo username è già presente
                            $query_verificaArtigiano = "SELECT ID FROM UTENTI WHERE NICK = ?";
                            $stmt_verificaArtigiano = mysqli_prepare($con, $query_verificaArtigiano);
                            mysqli_stmt_bind_param($stmt_verificaArtigiano, "s", $username); 
                            mysqli_stmt_execute($stmt_verificaArtigiano);
                            mysqli_stmt_store_result($stmt_verificaArtigiano);

                            if (mysqli_stmt_num_rows($stmt_verificaArtigiano) > 0) {
                                echo "<p class=\"erroreRegistrazione\">ERRORE - USERNAME GIÀ ESISTENTE! Scegli un altro username.</p>";
                                echo "<p>TORNA ALLA <a href=\"registra.php\">PAGINA DI REGISTRAZIONE</a> <p>";
                                $errore = true;
                                mysqli_stmt_close($stmt_verificaArtigiano);
                                mysqli_close($con);
                                return; // Blocca l'esecuzione
                            }
                            mysqli_stmt_close($stmt_verificaArtigiano);

                            // Primo inserimento in UTENTI
                            $query = "INSERT INTO UTENTI(NICK, PASSWORD, ARTIGIANO) VALUES (?, ?, ?)";
                            $stmt = mysqli_prepare($con, $query);
                            mysqli_stmt_bind_param($stmt, "ssi", $username, $password, $artigianoBool);
                            $result = mysqli_stmt_execute($stmt);

                            if (!$result) {
                                echo "<p>ERRORE INSERIMENTO UTENTE NELLA TABELLA \"UTENTI\": " . mysqli_error($con) . "</p>\n";
                            } else {
                                $idUtente = mysqli_insert_id($con);
                                // Debug:
                                echo "<p>ID utente generato: $idUtente</p>";

                                // Secondo inserimento in DATI_ARTIGIANI
                                $query2 = "INSERT INTO DATI_ARTIGIANI (ID_UTENTE, NAME, SURNAME, BIRTHDATE, CREDIT, ADDRESS) VALUES (?, ?, ?, ?, ?, ?)";
                                $stmt2 = mysqli_prepare($con, $query2);
                                mysqli_stmt_bind_param($stmt2, "isssds", $idUtente, $nome, $cognome, $dataNascita, $credito, $indirizzo);
                                $res2 = mysqli_stmt_execute($stmt2);

                                if (!$res2) {
                                    echo "<p>ERRORE INSERIMENTO IN DATI_ARTIGIANI: " . mysqli_error($con) . "</p>\n";
                                } else {
                                    echo "<h2>Registrazione completata con successo!</h2>";
                                    echo "<p class=\"successoRegistrazione\">GRAZIE $nome $cognome PER ESSERTI REGISTRATO!</p>";
                                    //strtotime($dataNascita) converte la stringa in un timestamp.
                                    //date("Y-m-d", ...) la riformatta sempre in AAAA-MM-GG (con zeri se servono).
                                    $dataNascitaFormattata = date("Y-m-d", strtotime($dataNascita));
                                    echo "<p class=\"successoRegistrazione\">DATA DI NASCITA:($dataNascitaFormattata)</p>";
                                    echo "<p class=\"successoRegistrazione\">INDIRIZZO: $indirizzo</p>";
                                    echo "<p class=\"successoRegistrazione\">CREDITO INSERITO: $credito €</p>";
                                    echo "<p class=\"successoRegistrazione\">USERNAME USATO: $username</p>";
                                    echo "<p class=\"successoRegistrazione\">PASSWORD DI " . strlen($password) . " CARATTERI</p>";
                                    echo "<p>TORNA ALLA <a href=\"home.php\">HOME PAGE </a></p>";
                                    $successo = true;
                                }

                                mysqli_stmt_close($stmt2);
                            }

                            mysqli_stmt_close($stmt);
                            mysqli_close($con);
                        }
                    }


                }

            ?> 

            <?php if (!$successo && !$errore): ?>

                <header>
                    <h1>REGISTRATI ORA</h1>
                </header>

                <label>
                    <input type="radio" name="tipoUtente" value="azienda" onclick="mostraForm('azienda')" checked>azienda
                </label>

                <label>
                    <input type="radio" name="tipoUtente" value="artigiano" onclick="mostraForm('artigiano')" >artigiano
                </label>

                

                <form id="formRegistrazioneAzienda" name="formRegistrazioneAzienda" method="GET" action="registra.php"
                 onSubmit="return validaFormAzienda(ragioneAzienda.value,indirizzoAzienda.value,usernameAzienda.value,passwordAzienda.value);">
                    <fieldset>
                        <legend>
                            ISCRIVITI PER INIZARE A CREARE UN FUTURO SOSTENIBILE
                        </legend>

                        <p class="iscrizione">
                            <label>
                                RAGIONE SOCIALE : <input type="text" name="ragioneAzienda" id="ragioneAzienda" maxlength="30" required=“required”>
                            </label>
                        </p>

                        <p class="iscrizione">
                            <label>
                                INDIRIZZO : <input type="text" name="indirizzoAzienda" id="indirizzoAzienda" required=“required”>
                            </label>
                        </p>

                        <p class="iscrizione">
                            <label>
                                USERNAME : <input type="text" name="usernameAzienda" id="usernameAzienda" maxlength="10" required=“required”>
                            </label>
                        </p>


                        <p class="iscrizione">
                            <label>
                                PASSWORD : <input type="text" name="passwordAzienda" id="passwordAzienda" maxlength="16" required=“required”>
                            </label>
                        </p>

                        <p>
                            <label> <input type="reset" value="CANCELLA"></label>
                            <label> <input type="submit" value="INVIA"></label>
                        </p>

                    </fieldset>
                </form>

                <form id="formRegistrazioneArtigiano" name="formRegistrazioneArtigiano" method="GET" action="registra.php"
                onSubmit="return validaFormArtigiano(nomeArtigiano.value,cognomeArtigiano.value,dataNascitaArtigiano.value,creditoArtigiano.value,indirizzoArtigiano.value,usernameArtigiano.value,passwordArtigiano.value);"> 
                    <fieldset>
                        <legend>
                            ISCRIVITI PER INIZARE A CREARE UN FUTURO SOSTENIBILE
                        </legend>


                        <p class="iscrizione">
                            <label>
                                NOME : <input type="text" name="nomeArtigiano" id="nomeArtigiano" maxlength="14" required=“required”>
                            </label>
                        </p>


                        <p class="iscrizione">
                            <label>
                                COGNOME : <input type="text" name="cognomeArtigiano" id="cognomeArtigiano" maxlength="16" required=“required”>
                            </label>
                        </p>


                        <p class="iscrizione">
                            <label>
                                DATA DI NASCITA(aaaa-mm-gg) : <input type="text" name="dataNascitaArtigiano" id="dataNascitaArtigiano" maxlength="10" required=“required”>
                            </label>
                        </p>

                        <p class="iscrizione">
                            <label>
                                CREDITO : <input type="text" name="creditoArtigiano" id="creditoArtigiano" required=“required”>
                            </label>
                        </p>

                        <p class="iscrizione">
                            <label>
                                INDIRIZZO : <input type="text" name="indirizzoArtigiano" id="indirizzoArtigiano" required=“required”>
                            </label>
                        </p>

                        <p class="iscrizione">
                            <label>
                                USERNAME : <input type="text" name="usernameArtigiano" id="usernameArtigiano" maxlength="10" required=“required”>
                            </label>
                        </p>


                        <p class="iscrizione">
                            <label>
                                PASSWORD : <input type="text" name="passwordArtigiano" id="passwordArtigiano" maxlength="16" required=“required”>
                            </label>
                        </p>

                        <p>
                            <label> <input type="reset" value="CANCELLA"></label>
                            <label> <input type="submit" value="INVIA"></label>
                        </p>

                    </fieldset>
                </form>

            <?php endif; ?>

        </main>

        
        <footer> 
            <p>Autore: Munteanu Flavius</p>
            <address>e-mail: <a href="mailto:munteanuflavius.fm@gmail.com">munteanuflavius.fm@gmail.com</a> </address>
            <a href="https://validator.w3.org">
                <img src="./img/HTML5_Logo_512.png" alt="Valid HTML 5" width="50">
            </a> 
        </footer> 

    </body>
</html>
