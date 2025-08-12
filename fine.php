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

    $regDataSelezionata  = '/^\d{4}-(0?[1-9]|1[0-2])-(0?[1-9]|[12]\d|3[01])$/';
    $erroreDataInesistente = false;


    if (!isset($_REQUEST['filtroData']) || $_REQUEST['filtroData'] === null || $_REQUEST['filtroData'] === ""){
        unset($_SESSION['FILTRO_DATA']);
    } else {
        $dataSelezionata = trim($_REQUEST['filtroData']);

        if (preg_match($regDataSelezionata, $dataSelezionata)) {
            // separa anno, mese e giorno
            list($anno, $mese, $giorno) = explode('-', $dataSelezionata);
            $dataMessaggio = $dataSelezionata;
            $dataFormattata = date("Y-m-d", strtotime($dataSelezionata));

            if (checkdate((int)$mese, (int)$giorno, (int)$anno)) {
                $_SESSION['FILTRO_DATA'] = $dataFormattata;
            } else {
                $erroreDataInesistente = true;
                unset($_SESSION['FILTRO_DATA']);
            }
        } else {
            echo "<p style='color:red'>Formato data non valido!</p>";
            unset($_SESSION['FILTRO_DATA']);
        }
        
    }


?>

<!doctype html>

<html lang="it">
    <head>
        <meta charset="utf-8" />
        <title>HOME PAGE SITO</title>
        <meta name="author" content="Munteanu Flavius George">
        <meta name="description" content="Piattaforma web per connettere aziende che scartano materiali con artigiani e designer sostenibili. Un progetto per il riuso responsabile e l'economia circolare.">
        <meta name="keywords" content="riciclo, sostenibilità, materiali scartati, artigiani, designer, economia circolare, aziende, PHP, Politecnico di Torino">
        <link rel="next" href="">
        <link rel="stylesheet" type="text/css" href="sito_style.css">
        <script defer src="functions.js"></script>
        <link rel="icon" type="image/png" href="img/sitoFavIcon.png">
    </head>

    <body>
        <main>

            <h1>PAGINA CONCLUSIONE</h1>

            <?php
                if (!isset($_SESSION['CARRELLO']) || empty($_SESSION['CARRELLO'])) {
                    echo "<p>Errore - Carrello vuoto o sessione scaduta.</p>\n";
                } else {
                    $con = mysqli_connect('localhost', "modificatore", "Str0ng#Admin9", "eco_scambio");
                
                    if (mysqli_connect_errno()) {
                        echo "<p>Errore connessione al DBMS: ".mysqli_connect_error()."</p>\n";
                    } else {
                        $errore = false;
                        // 1️⃣ Controllo disponibilità stock
                        foreach ($_SESSION['CARRELLO'] as $id => $quantita) {
                            $query = "SELECT QUANTITA FROM MATERIALI WHERE ID = ?";
                            $stmt = mysqli_prepare($con, $query);
                            mysqli_stmt_bind_param($stmt, "i", $id);
                            mysqli_stmt_execute($stmt);
                            mysqli_stmt_bind_result($stmt, $disponibile);
                            mysqli_stmt_fetch($stmt);
                            mysqli_stmt_close($stmt);

                            if ($quantita > $disponibile) {
                                $errore = true;
                                echo "<p>Errore: quantità richiesta per l'ID $id non disponibile.</p>";
                                break;
                            }

                        }

                        // 2️⃣ Se nessun errore → aggiorno le quantità
                        if (!$errore) {
                            foreach ($_SESSION['CARRELLO'] as $id => $quantita) {
                                $query = "UPDATE MATERIALI SET QUANTITA = QUANTITA - ? WHERE ID = ?";
                                $stmt = mysqli_prepare($con, $query);
                                mysqli_stmt_bind_param($stmt, "ii", $quantita, $id);
                                mysqli_stmt_execute($stmt);
                                mysqli_stmt_close($stmt);
                            }

                            // 3️⃣ Aggiorno credito utente nel DB
                            $nick = $_SESSION['NICK'];
                            $query = "UPDATE DATI_ARTIGIANI SET CREDIT = CREDIT - ? WHERE ID_UTENTE = (SELECT ID FROM UTENTI WHERE NICK = ?)";
                            $stmt = mysqli_prepare($con, $query);
                            mysqli_stmt_bind_param($stmt, "ds", $_SESSION['COSTO_TOTALE'], $nick);
                            mysqli_stmt_execute($stmt);
                            mysqli_stmt_close($stmt);

                            // 4️⃣ Aggiorno credito in sessione
                            $_SESSION['CREDIT'] -= $_SESSION['COSTO_TOTALE'];

                            // 🔹 Svuota il carrello
                            unset($_SESSION['CARRELLO']);
                            unset($_SESSION['COSTO_TOTALE']);

                            echo "<p>Acquisto completato con successo!</p>";
                            echo "<p class=\"move\"> <a href='domanda.php'> CONTINUA I TUOI ACQUISTI </a></p>";


                        }

                        mysqli_close($con);

                    }
                

            ?>




            <?php
                }
            ?> 



        </main>


        <footer> 
            <p>Autore: Munteanu Flavius</p>
            <address>e-mail: <a href="mailto:munteanuflavius.fm@gmail.com">munteanuflavius.fm@gmail.com</a>
            </address>
            <a href="https://validator.w3.org">
            <img src="./img/HTML5_Logo_512.png" alt="Valid HTML 5" width="50">
            </a> 
        </footer> 

    </body>
</html>