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

        <h2>PAGINA DOMANDA X ARTIGIANO</h2>

        <?php if (empty($_SESSION['ARTIGIANO']) || $_SESSION['ARTIGIANO'] == false): ?>

            <p class="avvisoDomanda" >Attenzione! Questa pagina è riservata agli artigiani registrati. Inserisci le credenziali prima di procedere all’acquisto.</p>

        <?php else: ?>

            <form id="formData" name="formData" method="GET" action="<?php echo $_SERVER['PHP_SELF'];?>"
            onSubmit="validaFiltroData(filtroData.value);">
                <fieldset>

                    <p class="login">
                        <label>
                            MOSTRA SOLO DAL : <input type="text" name="filtroData" id="filtroData" maxlength="10">
                        </label>
                    </p>


                    <p>
                        <label> <input type="submit" value="FILTRA"></label>
                    </p>

                    <?php
                        if ($erroreDataInesistente) {
                            echo "<p class=\"erroreRegistrazione\">DATA INSERITA \"" . $dataMessaggio ."\" NON ESISTENTE </p>";
                        }
                    ?>
                </fieldset>
            </form>  
                        
        <?php endif; ?>

        <?php
            // Connessione DB
            $server_ip = $_SERVER['SERVER_ADDR'];
            $host = ($server_ip === '::1' || $server_ip === '127.0.0.1') ? 'localhost' : $server_ip;                    
            $con = mysqli_connect($host, "lettore", "P@ssw0rd!", "eco_scambio"); 

            if (mysqli_connect_errno()) {
                echo "<p>Errore connessione al DBMS: ".mysqli_connect_error()."</p>\n";
            }
            else
            {
        ?>

        <form name="formAcquistaMateriale" id="formAcquistaMateriale" action="conferma.php" onSubmit="return checkInt(this);">


            <table>

                <caption>MATERIALI DISPONIBILI DOMANDA</caption>

                <tr>
                    <th>NOME</th>
                    <th>DESCRIZIONE</th>
                    <th>DATA</th>
                    <th>QUANTITA</th>
                    <th>COSTO UNITARIO</th>
                    <th>AGGIUNGI AL CARRELLO</th>
                </tr>

                <?php
                    if (!empty($_SESSION['FILTRO_DATA'])) {
                        $query = "SELECT ID, NOME, DESCRIZIONE, QUANTITA, COSTO, DATA FROM MATERIALI WHERE data >= ? ORDER BY data DESC";
                        $stmt = mysqli_prepare($con, $query);
                        mysqli_stmt_bind_param($stmt, "s", $_SESSION['FILTRO_DATA']);
                    } else {
                        $query = "SELECT ID, NOME, DESCRIZIONE, QUANTITA, COSTO, DATA FROM MATERIALI ORDER BY data DESC";
                        $stmt = mysqli_prepare($con, $query);
                    }
                    
                    $result = mysqli_stmt_execute($stmt);
                    mysqli_stmt_bind_result($stmt,$idMateriale, $nome, $descrizione, $quantita, $costo, $data);

                    if(!$result)
                        echo "<tr>\n<td>Errore query fallita: ". mysqli_stmt_error($stmt)."</td>\n</tr>\n";
                    else{

                        while ($row = mysqli_stmt_fetch($stmt)) {

                            $valPre = 0;
                            if (!empty($_SESSION['CARRELLO']) && isset($_SESSION['CARRELLO'][$idMateriale])) {
                                // non superare la quantità disponibile
                                //Usa min() per assicurarsi che, se la quantità salvata è più alta di quella
                                // disponibile in magazzino ($quantita), si prenda comunque il massimo consentito
                                $valPre = min((int)$_SESSION['CARRELLO'][$idMateriale], (int)$quantita);
                            }
                            echo "<tr>\n";
                            echo "<td>".htmlspecialchars($nome)."</td>\n";
                            echo "<td>".htmlspecialchars($descrizione)."</td>\n";
                            echo "<td>".htmlspecialchars($data)."</td>\n";
                            echo "<td>".(int)$quantita."</td>\n";
                            echo "<td>".number_format($costo, 2, ',', '.')." &euro;</td>\n";     
                            echo "<td><input type='number' name='quantita[$idMateriale]' min='0' max='" . (int)$quantita . "' value='" . $valPre . "'></td>\n";      
                            echo "</tr>\n";
                        }
                    }

                    mysqli_stmt_close($stmt);
                    mysqli_close($con);
                

                ?>
                <tr>
                    <td colspan="4">
                        <p>
                            <input type="reset" value="Annulla">
                            <input type="submit" value="Acquista">
                        </p>
                    </td>
                </tr>

            </table>

        </form>

        <div>
            
        </div>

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