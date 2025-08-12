<?php
    error_reporting(E_ALL);
    ini_set('display_errors', 1);

    $session = true;
    
    if( session_status() === PHP_SESSION_DISABLED  )
        $session = false;
    elseif( session_status() !== PHP_SESSION_ACTIVE ){
        session_start();

        $errore = false;
        $arrayAssociativoErrori = [];
        $arrayAssociativoErroriModifica = [];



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

        $server_ip = $_SERVER['SERVER_ADDR'];

        /* 1) GATE DI ACCESSO: solo utente loggato e NON artigiano */
        if (empty($_SESSION['NICK']) || !isset($_SESSION['ARTIGIANO']) || $_SESSION['ARTIGIANO'] != 0) {
            // opzionale: header('Location: login.php'); exit;
            $bloccato = true;  // mostrerai un messaggio nella pagina
        } else {
            $bloccato = false;
        }

        if(!$bloccato && $_SERVER["REQUEST_METHOD"] === "GET" && isset($_REQUEST['nomeOfferta']) && isset($_REQUEST['descrizioneOfferta']) 
            && isset($_REQUEST['dataOfferta']) && isset($_REQUEST['quantitaOfferta']) && isset($_REQUEST['costoOfferta'])) {
                $nomeOfferta = trim($_REQUEST['nomeOfferta']);
                $descrizioneOfferta = trim($_REQUEST['descrizioneOfferta']);
                $dataOfferta = trim($_REQUEST['dataOfferta']);
                $quantitaOfferta = trim($_REQUEST['quantitaOfferta']);
                $costoOfferta = trim($_REQUEST['costoOfferta']);

                // accetta sia virgola che punto → normalizza al punto
                $costoOfferta = str_replace(',', '.', $costoOfferta);

                // Nome: lunghezza 10-40, solo lettere/numeri/spazi
                $regNome = '/^(?=.{10,40}$)[A-Za-z0-9 ]+$/u';
                // Descrizione: qualunque carattere, max 250 (anche con a capo)
                $regDescrizione = '/^[\s\S]{1,250}$/u'; // uso [\s\S] invece di flag /s
                // Data: formato aaaa-mm-gg
                $regData = '/^\d{4}-(0?[1-9]|1[0-2])-(0?[1-9]|[12]\d|3[01])$/';
                // Quantità: intero positivo (niente zero iniziale a meno di "0" singolo)
                $regQuantita = '/^[1-9]\d*$/';
                // Costo: centesimi multipli di 5 o intero senza parte decimale
                $regCosto = '/^(?:[1-9]\d*(?:\.\d[05])?|0\.(?:0[5]|[1-9][05]))$/';

                //USO UN ARRAY ASSOCIATIVO CON CHIAVI CORRISPONDENTI AI NOMI DEI CAMPI, in modo che la validazione delle regex lato server , mostri un messaggio 
                //affianco all'input in cui è sbagliato il formato


                if(!preg_match($regNome,$nomeOfferta)){
                    $arrayAssociativoErrori['nomeOfferta'] = "ERRORE - FORMATO NOME MATERIALE SBAGLIATO! (10-40 caratteri, solo lettere/numeri/spazi)";
                    $errore = true;
                }
                if(!preg_match($regDescrizione,$descrizioneOfferta)){
                    $arrayAssociativoErrori['descrizioneOfferta'] = "ERRORE - FORMATO DESCRIZIONE MATERIALE SBAGLIATO! Descrizione troppo lunga (max 250 caratteri)";
                    $errore = true;
                }

                if(!preg_match($regData,$dataOfferta)){
                    $arrayAssociativoErrori['dataOfferta'] = "ERRORE - FORMATO DATA MATERIALE SBAGLIATO! (aaaa-mm-gg)";
                    $errore = true;
                }

                if(!preg_match($regQuantita,$quantitaOfferta)){
                    $arrayAssociativoErrori['quantitaOfferta'] = "ERRORE - FORMATO QUANTITA MATERIALE SBAGLIATO! Quantità deve essere un intero positivo ";
                    $errore = true;
                }                

                if(!preg_match($regCosto,$costoOfferta)){
                    $arrayAssociativoErrori['costoOfferta'] = "ERRORE - FORMATO COSTO MATERIALE SBAGLIATO! Costo non valido (centesimi multipli di 5)";                
                    $errore = true;
                }                
                
                if($errore === false){
                    // sanitizza/normalizza valori prima dell'INSERT
                    $quantita = (int)$quantitaOfferta;
                    // forza il separatore decimale con punto e due decimali
                    $costo = number_format((float)$costoOfferta, 2, '.', '');      
                    
                    $server_ip = $_SERVER['SERVER_ADDR'];
                    echo "<p>$server_ip</p>";
                    // Se il server è in locale (IPv6 o IPv4), usa 'localhost'
                    $host = ($server_ip === '::1' || $server_ip === '127.0.0.1') ? 'localhost' : $server_ip;
                    $con = mysqli_connect($host, "modificatore", "Str0ng#Admin9", "eco_scambio");

                    if (mysqli_connect_errno()) {
                        echo "<p>Errore connessione al DBMS: ".mysqli_connect_error()."</p>\n";
                    } else {
                        $idUtente = $_SESSION['ID_UTENTE'];

                        $query = "INSERT INTO MATERIALI (NOME, DESCRIZIONE, DATA, QUANTITA, COSTO, ID_UTENTE) VALUES (?,?,?,?,?,?)";
                        $stmt = mysqli_prepare($con, $query);
                        mysqli_stmt_bind_param($stmt, "sssidi", $nomeOfferta, $descrizioneOfferta, $dataOfferta, $quantita, $costo, $idUtente);
                        $result = mysqli_stmt_execute($stmt);

                        if(!$result)
                            echo "<p>Errore query fallita: ".mysqli_error($con)."</p>\n";
                        else
                            echo "<h2>Dati inseriti con successo!</h2>";
                            
                        mysqli_stmt_close($stmt);

                    }

                    mysqli_close($con);



                }

        } else {
            echo "<p>Errore - Dati mancanti.</p>\n";
        }



        /* === BLOCCO MODIFICA MATERIALE (descrizione, quantita, costo) ===
        - Attivo solo per azienda loggata
        - Valida i campi
        - Verifica ownership del materiale
        - Aggiorna il record se tutto ok
        */
        if (!$bloccato && $_SERVER['REQUEST_METHOD'] === 'GET' && isset($_REQUEST['idMateriale'], $_REQUEST['nuovaDescrizione'], $_REQUEST['nuovaQuantita'], $_REQUEST['nuovoCosto'])) {
            $idMateriale = (int) $_REQUEST['idMateriale'];
            $nuovaDescrizione = trim($_REQUEST['nuovaDescrizione']);
            $nuovaQuantita = trim($_REQUEST['nuovaQuantita']);
            $nuovoCosto = trim($_REQUEST['nuovoCosto']);

            // per mostrare eventuali errori sotto i campi della riga in modifica
            $erroreMod = false;

            // Regex come da specifica: descrizione max 250, quantita intero positivo
            $regDescrizione = '/^[\s\S]{1,250}$/u';
            $regQuantita = '/^[1-9]\d*$/';
            $regCosto = '/^(?:[1-9]\d*(?:\.\d[05])?|0\.(?:0[5]|[1-9][05]))$/';

            if (!preg_match($regDescrizione, $nuovaDescrizione)) {
                $arrayAssociativoErroriModifica['nuovaDescrizione'] = "Descrizione troppo lunga (max 250 caratteri).";
                $erroreMod = true;
            }
            if (!preg_match($regQuantita, $nuovaQuantita)) {
                $arrayAssociativoErroriModifica['nuovaQuantita'] = "Quantità deve essere un intero positivo.";
                $erroreMod = true;
            }

            if (!preg_match($regCosto, $nuovoCosto)) {
                $arrayAssociativoErroriModifica['nuovoCosto'] = "Costo dev'essere (ex: 12.35).CENTESIMI MULTIPLI DI 5";
                $erroreMod = true;
            }


            // Se errori, forzo riapertura riga in modifica
            if ($erroreMod) {
                $modificaId = $idMateriale; // usato più sotto nella tabella
            } else {
                // Connessione con utente 'modificatore' (principio dei privilegi minimi)
                $server_ip = $_SERVER['SERVER_ADDR'];
                $host = ($server_ip === '::1' || $server_ip === '127.0.0.1') ? 'localhost' : $server_ip;
                $con = mysqli_connect($host, "modificatore", "Str0ng#Admin9", "eco_scambio");

                if (mysqli_connect_errno()) {
                    echo "<p>Errore connessione al DBMS: " . mysqli_connect_error() . "</p>\n";
                } else {
                    // 1) Verifica che il materiale esista e sia dell’utente loggato
                    $stmt = mysqli_prepare($con, "SELECT ID_UTENTE FROM MATERIALI WHERE ID=?");
                    mysqli_stmt_bind_param($stmt, "i", $idMateriale);
                    mysqli_stmt_execute($stmt);
                    mysqli_stmt_bind_result($stmt, $proprietarioId);
                    $trovato = mysqli_stmt_fetch($stmt);
                    mysqli_stmt_close($stmt);

                    if (!$trovato) {
                        echo "<p>Materiale non trovato.</p>";
                    } elseif (!isset($_SESSION['ID_UTENTE']) || (int)$proprietarioId !== (int)$_SESSION['ID_UTENTE']) {
                        echo "<p>Non sei autorizzato a modificare questo materiale.</p>";
                    } else {
                        // 2) Aggiorna i 3 campi
                        $nuovaQuantitaInt = (int)$nuovaQuantita;
                        // $nuovoCosto già normalizzato a due decimali
                        $stmt = mysqli_prepare($con, "UPDATE MATERIALI SET DESCRIZIONE=?, QUANTITA=?, COSTO=? WHERE ID=? AND ID_UTENTE=?");
                        mysqli_stmt_bind_param($stmt, "sidii", $nuovaDescrizione, $nuovaQuantitaInt, $nuovoCosto, $idMateriale, $_SESSION['ID_UTENTE']);
                        $ok = mysqli_stmt_execute($stmt);
                        $aff = mysqli_stmt_affected_rows($stmt);
                        mysqli_stmt_close($stmt);
                        mysqli_close($con);

                        if (!$ok) {
                            echo "<p>Errore durante l'aggiornamento: " . mysqli_error($con) . "</p>";
                        } else {
                            if ($aff === 1) {
                                echo "<h3>Modifica salvata con successo.</h3>";
                            } else {
                                // nessun cambiamento effettivo nei valori
                                echo "<p>Nessuna modifica effettuata (i valori sono identici a prima).</p>";
                            }
                        }
                    }
                }
            }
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

        <h2>LISTA MATERIALI OFFERTI</h2>

        
        <?php
            $server_ip = $_SERVER['SERVER_ADDR'];
            // Se il server è in locale (IPv6 o IPv4), usa 'localhost'
            $host = ($server_ip === '::1' || $server_ip === '127.0.0.1') ? 'localhost' : $server_ip;
            $con = mysqli_connect($host, "lettore", "P@ssw0rd!", "eco_scambio");                 
                if (mysqli_connect_errno()) {
                    echo "<p>Errore connessione al DBMS: ".mysqli_connect_error()."</p>\n";
                }
                else
                {
        ?>

        <table>
            <tr>
                <td colspan="4">Listino Auto</td>
            </tr>

            <thead>
                <tr>
                    <th>NOME</th>
                    <th>DESCRIZIONE</th>
                    <th>DATA</th>
                    <th>QUANTITA</th>
                    <th>COSTO UNITARIO</th>
                </tr>
            </thead>

            <tbody>
                <?php
                    $query = "SELECT ID, NOME, DESCRIZIONE, DATA, QUANTITA, COSTO, ID_UTENTE FROM MATERIALI";
                    $stmt= mysqli_prepare($con, $query);
                    if(!mysqli_stmt_execute($stmt))
                        echo "<tr>\n<td colspan='4'>Errore, query fallita: ".mysqli_error($con)."</td>\n</tr>\n";
                    else
                    {
                        mysqli_stmt_bind_result($stmt,$idMateriale, $nome, $descrizione, $data, $quantita,$costo,$idUtenteMateriale);

                        // 👇 NON sovrascrivere $modificaId se è già stato impostato dal blocco di validazione
                        if (!isset($modificaId)) {
                            $modificaId = isset($_GET['ModificaId']) ? (int) $_GET['ModificaId'] : null;
                        }
                        while(mysqli_stmt_fetch($stmt)){
                            echo "<tr>\n
                            <td>$nome</td>\n
                            <td>$descrizione</td>\n
                            <td>$data</td>\n
                            <td>$quantita</td>\n
                            <td>&euro; ".number_format($costo,2,',','.')."</td>\n";

                            // Se il materiale è dell'utente loggato → pulsante modifica
                            if (isset($_SESSION['ID_UTENTE']) && $_SESSION['ID_UTENTE'] == $idUtenteMateriale) {
                                echo "<td>
                                        <form name='formPulsanteModifica' id='formPulsanteModifica' method='GET' action='" . $_SERVER['PHP_SELF'] . "' >    
                                            <input type='hidden' name='ModificaId' value='$idMateriale'>                                    
                                            <input type='submit' value='MODIFICA IL TUO MATERIALE'>
                                        </form>
                                    </td>";
                            } else {
                                echo "<td></td>";
                            }


                            echo "</tr>\n";

                            // SE È IL MATERIALE DA MODIFICARE → MOSTRA RIGA INPUT
                            if ($modificaId === $idMateriale) {
                                echo "<tr>\n
                                    <td>NON MODIFICABILE</td>\n
                                    <td>
                                        <form name='formModificaMateriale' id='formModificaMateriale' method='GET' action='" . $_SERVER['PHP_SELF'] . "' > 
                                            <input type='hidden' name='idMateriale' value='$idMateriale'>
                                            <input type='text' name='nuovaDescrizione' value='" . htmlspecialchars($descrizione) . "'>
                                            " . (!empty($arrayAssociativoErroriModifica['nuovaDescrizione']) ? "<span class='error'>".htmlspecialchars($arrayAssociativoErroriModifica['nuovaDescrizione'])."</span>" : "") . "
                                    </td>\n
                                    <td>NON MODIFICABILE</td>\n
                                    <td>
                                        <input type='number' name='nuovaQuantita' value='$quantita'>
                                        " . (!empty($arrayAssociativoErroriModifica['nuovaQuantita']) ? "<span class='error'>".htmlspecialchars($arrayAssociativoErroriModifica['nuovaQuantita'])."</span>" : "") . "
                                    </td>\n
                                    <td>
                                        <input type='text' name='nuovoCosto' value='" . number_format($costo, 2, '.', '') . "'>
                                        " . (!empty($arrayAssociativoErroriModifica['nuovoCosto']) ? "<span class='error'>".htmlspecialchars($arrayAssociativoErroriModifica['nuovoCosto'])."</span>" : "") . "
                                    </td>\n
                                    <td>
                                            <div>
                                            
                                                <input type='submit' value='CONFERMA MODIFICA'>
                                            </div>
                                        </form>
                                    </td>\n
                                </tr>\n";

                            }



                    }  
                    
                    mysqli_stmt_close($stmt);

                    mysqli_close($con);

                    }    
                ?>
        
                <form name="formAggiungiMateriale" id="formAggiungiMateriale" action="<?php echo $_SERVER['PHP_SELF'];?>" method="GET" >
                <!-- onSubmit="return validaAggiungiMateriale(nomeOfferta.value,descrizioneOfferta.value,dataOfferta.value,quantitaOfferta.value,costoOfferta.value);" --> 
                    <tr>
                        <td colspan="4"></td>
                    </tr>
                    <tr>
                        <td colspan="4"><strong>Aggiungi MATERIALE:</strong></td>
                    </tr>
                    <tr>
                        <td class="label">NOME:</td>
                        <td colspan="3" class="number"><input type="text" name="nomeOfferta" id="nomeOfferta" maxlength="40" required="required">
                            <?php if (!empty($arrayAssociativoErrori['nomeOfferta'])): ?>
                                <span class="error"><?= htmlspecialchars($arrayAssociativoErrori['nomeOfferta']) ?></span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <tr>
                        <td class="label">DESCRIZIONE:</td>
                        <td colspan="3" class="number"><input type="text" name="descrizioneOfferta" id="descrizioneOfferta" maxlength="250" required="required">
                            <?php if (!empty($arrayAssociativoErrori['descrizioneOfferta'])): ?>
                                <span class="error"><?= htmlspecialchars($arrayAssociativoErrori['descrizioneOfferta']) ?></span>
                            <?php endif; ?>                        
                        </td>
                    </tr>
                    <tr>
                        <td class="label">DATA:</td>
                        <td colspan="3" class="number"><input type="text" name="dataOfferta" id="dataOfferta" maxlength="10" required="required">
                            <?php if (!empty($arrayAssociativoErrori['dataOfferta'])): ?>
                                <span class="error"><?= htmlspecialchars($arrayAssociativoErrori['dataOfferta']) ?></span>
                            <?php endif; ?>  
                        </td>
                    </tr>
                    <tr>
                        <td class="label">QUANTITA:</td>
                        <td colspan="3" class="number"><input type="text" name="quantitaOfferta" id="quantitaOfferta" required="required">
                            <?php if (!empty($arrayAssociativoErrori['quantitaOfferta'])): ?>
                                <span class="error"><?= htmlspecialchars($arrayAssociativoErrori['quantitaOfferta']) ?></span>
                            <?php endif; ?>                          
                        </td>
                    </tr>
                    <tr>
                        <td class="label">COSTO UNITARIO (€):</td>
                        <td colspan="3" class="number"><input type="text" name="costoOfferta" id="costoOfferta" required="required">
                            <?php if (!empty($arrayAssociativoErrori['costoOfferta'])): ?>
                                <span class="error"><?= htmlspecialchars($arrayAssociativoErrori['costoOfferta']) ?></span>
                            <?php endif; ?>                          
                        </td>
                    </tr>
                    <tr>
                        <td colspan="4"><input type="submit" value="AGGIUNGI MATERIALE"></td>
                    </tr>
                </form>
            </tbody>
        </table>
 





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