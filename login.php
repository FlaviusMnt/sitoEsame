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
        if (!isset($_SESSION['NICK'])) $_SESSION['NICK'] = "";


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
        <title>LOGIN SITO</title>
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
            <div class="contenitoreLogin">

            


            <?php
                $erroreLogin = false;
                $successoLogin = false;


                if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['user']) && isset($_POST['pwd'])) {
                    
                    $username = trim($_POST['user']);
                    $password = trim($_POST['pwd']);

                    $server_ip = $_SERVER['SERVER_ADDR'];
                    $host = ($server_ip === '::1' || $server_ip === '127.0.0.1') ? 'localhost' : $server_ip;
                    $con = mysqli_connect($host, "lettore", "P@ssw0rd!", "eco_scambio"); 


                    if (mysqli_connect_errno()) {
                        echo "<p>Errore connessione al DBMS: ".mysqli_connect_error()."</p>\n";
                    }else{

                        $query = "SELECT * FROM UTENTI WHERE NICK = ? AND PASSWORD = ?";
                        $stmt = mysqli_prepare($con, $query);
                        mysqli_stmt_bind_param($stmt, "ss", $username, $password);
                        mysqli_stmt_execute($stmt);
                        $result = mysqli_stmt_get_result($stmt);

                        if (mysqli_num_rows($result) === 1) {
                            $row = mysqli_fetch_assoc($result);

                            // Salvataggio in sessione
                            $_SESSION['NICK'] = $row['NICK'];
                            $_SESSION['ARTIGIANO'] = $row['ARTIGIANO'];
                            $_SESSION['ID_UTENTE'] = $row['ID'];


                            // Reindirizzamento in base al tipo di utente
                            if ($row['ARTIGIANO'] == 1) {
                                //ARTIGIANO -> PRENDO CREDITO
                                $queryCredito = "SELECT CREDIT FROM DATI_ARTIGIANI WHERE ID_UTENTE = ?";
                                $stmt_credito = mysqli_prepare($con, $queryCredito);
                                mysqli_stmt_bind_param($stmt_credito, "i", $row['ID']);
                                mysqli_stmt_execute($stmt_credito);
                                $result_credito = mysqli_stmt_get_result($stmt_credito);

                                if ($row_credito = mysqli_fetch_assoc($result_credito)) {
                                    $_SESSION['CREDIT'] = $row_credito['CREDIT'];
                                }

                                mysqli_stmt_close($stmt_credito);

                                $_SESSION['ARTIGIANO'] = true;
                                // 🔹 CREAZIONE COOKIE SE RICORDAMI È SPUNTATO
                                if (isset($_POST['ricordami'])) {
                                    setcookie('nick', $row['NICK'], time() + (72 * 60 * 60), '/', '', false, true); // 72 ore
                                    setcookie('pwd',  $password,     time() + (72 * 60 * 60), '/', '', false, true);
                                }

                                header("Location: domanda.php");
                                $successoLogin = true;
                                exit();
                            } else {
                                header("Location: offerta.php");
                                $successoLogin = true;
                                exit();
                            }
                            // Accesso riuscito

                        } else {
                            $erroreLogin = true;
                        }

                        mysqli_stmt_close($stmt);
                        mysqli_close($con);
                    }
                }
                

            ?>

            <?php if (!$successoLogin): ?>


                <header>
                    <h1>LOGIN AREA UTENTE</h1>
                </header>

    

                    
                <!-- <form action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" method="post"> 
                    perché htmlspecialchars() impedisce che un utente malintenzionato possa iniettare 
                    codice HTML/JS nel nome della pagina sfruttando $_SERVER['PHP_SELF'].-->

                    <form id="formLogin" name="formLogin" method="POST" action="<?php echo $_SERVER['PHP_SELF'];?>">
                        <fieldset>
                            <legend>
                                INSERISCI LE CREDENZIALI
                            </legend>

                            <p class="login">
                                <label>
                                    USERNAME : <input type="text" name="user" id="user" maxlength="10">
                                </label>
                            </p>

                            <p class="login">
                                <label>
                                    PASSWORD : <input type="text" name="pwd" id="pwd" maxlength="16">
                                </label>
                            </p>

                            <?php
                                if ($erroreLogin) {
                                    echo "<p class=\"erroreRegistrazione\">Credenziali non riconosciute. RIPROVA</p>";
                                }
                            ?>


                            <p>
                                <label> <input type="reset" value="CANCELLA"></label>
                                <label> <input type="submit" value="INVIA"></label>
                            </p>

                            <p class="login">
                                <label>
                                    <input type="checkbox" name="ricordami" id="ricordami">
                                    Ricordami per 72 ore
                                </label>
                            </p>

                        </fieldset>
                    </form>

                    <p>NON HAI UN ACCOUNT? <a href="registra.php"><span class="registratiLink">REGISTRATI</span></a></p>


            <?php endif; ?>

            </div>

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
