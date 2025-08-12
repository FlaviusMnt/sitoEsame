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

        <header>
          <h1>Benvenuto su EcoMateria</h1>
          <p class="introduzione">Riduciamo gli sprechi, diamo nuova vita ai materiali.</p>
        </header>
<!--
        <form>
          <p>CERCA :</p>
          <input type="search" name="search" placeholder="ENTER A KEYWORD .. ">
          <input type="submit" value="CERCA">
        </form>
-->

        <section>
          <h2>EcoMateria.<span class="contrastoTitolo">Tutto quello che ti serve per ridare valore agli scarti.</span></h2>
          <p class="introduzione">Ogni anno, tonnellate di materiali vengono scartati dalle aziende e finiscono in discarica.</p>
          <p class="introduzione">Allo stesso tempo, tanti artigiani e designer cercano risorse per i loro progetti sostenibili.</p>
          <p class="introduzione">Qui creiamo il collegamento tra chi ha e chi può riutilizzare.</p>
        </section>

          <section class="invitoRegistrazione">
            <h2>Perché registrarsi?</h2>
            <ul>
              <li>✅ Se sei un'azienda: dai nuova vita ai tuoi scarti e riduci l’impatto ambientale.</li>
              <li>✅ Se sei un artigiano: trova materiali a basso costo e aiuta il pianeta.</li>
            </ul>
            <p>Unisciti a noi nel costruire un futuro più sostenibile.</p>
            <p><a href="registra.php">Registrati ora</a> e inizia a fare la differenza.</p>
          </section>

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
