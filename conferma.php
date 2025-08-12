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

    // Salvo la selezione per poterla ripristinare tornando indietro
    if (isset($_REQUEST['quantita']) && is_array($_REQUEST['quantita'])) {
        $_SESSION['CARRELLO'] = [];
        foreach ($_REQUEST['quantita'] as $id => $q) {
            if (preg_match('/^\d+$/', trim((string)$q)) && (int)$q > 0) {
                $_SESSION['CARRELLO'][(int)$id] = (int)$q;
            }
        }
    }

    // Se premo Reset da questa pagina: svuoto carrello e torno a DOMANDA
    if (isset($_REQUEST['cancellaTuttoCarrello']) && $_REQUEST['cancellaTuttoCarrello'] === 'Reset') {
        unset($_SESSION['CARRELLO']);
        unset($_SESSION['COSTO_TOTALE']);
        header('Location: domanda.php');
        exit;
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
            <h1>RIEPILOGO CARRELLO</h1>
            <?php
                $err = false;
                $almenoUnElementoMaggioreDiZero = false;
                
                if(isset($_REQUEST['quantita'])){
                    /* Controllo valori numerici */
                    foreach($_REQUEST['quantita'] as $v) {
                        if(!preg_match("/^\d+$/",trim($v))) {
                            $err = true;
                        }
                        if(trim($v) > 0) {
                            $almenoUnElementoMaggioreDiZero = true;
                        }
                    }
                    
                    if($err) {
                        echo "<p>Errore - Formato QUANTITA PRODOTTO non corretto!\nDEV'ESSERE UN INTERO SENZA PUNTI O VIRGOLE</p>\n";
                    } else if (!$almenoUnElementoMaggioreDiZero) {
                        echo "<p>Errore - Almeno un prodotto deve avere una quantita' maggiore di zero</p>\n";
                    } else {
                        $costo_totale = 0;
                                
                        $con = mysqli_connect('localhost', "lettore", "P@ssw0rd!", "eco_scambio");
                                
                        if (mysqli_connect_errno()) {
                            echo "<p>Errore connessione al DBMS: ".mysqli_connect_error()."</p>\n";
                        } else {  
            ?>

            <table>

                <caption>RIEPILOGO CARRELLO SERIO NO PARLA TANTO</caption>

                <tr>
                    <th>NOME</th>
                    <th>COSTO UNITARIO</th>
                    <th>QUANTITA</th>
                    <th>COSTO PARZIALE PRODOTTO</th>
                </tr>
                
                <?php
                    $query = "SELECT ID, NOME, COSTO FROM MATERIALI ORDER BY DATA DESC";
                    $stmt = mysqli_prepare($con, $query);

                    $result = mysqli_stmt_execute($stmt);
                    mysqli_stmt_bind_result($stmt, $idMateriale, $nome, $costo);

                    if (!$result) {
                        echo "<tr><td colspan='3'>Errore query fallita: " . mysqli_stmt_error($stmt) . "</td></tr>";
                    } else {

                        $costo_totale = 0;

                        while (mysqli_stmt_fetch($stmt)) {
                            // Legge la quantità inviata dal form per questo materiale
                            $quantita = isset($_REQUEST['quantita'][$idMateriale]) ? intval(trim($_REQUEST['quantita'][$idMateriale])) : 0;

                            if ($quantita > 0) {
                                $costo_parziale = $costo * $quantita;   

                                echo "<tr>\n";
                                echo "<td>" . htmlspecialchars($nome) . "</td>\n";
                                echo "<td>" . number_format($costo, 2, ',', '.') . " &euro;</td>\n";
                                echo "  <td>" . (int)$quantita . "</td>\n";
                                echo "<td>" . number_format($costo_parziale, 2, ',', '.') . " &euro;</td>\n";
                                echo "</tr>\n";

                                $costo_totale += $costo_parziale;

                                // 🔹 Salvo prezzo unitario nella sessione
                                $_SESSION['PREZZI_UNITARI'][$idMateriale] = $costo;


                            }
                        }
                        echo "<tr><td colspan='3'>Costo totale: " . number_format($costo_totale, 2, ',', '.') . " &euro;</td></tr>";
                        $_SESSION['COSTO_TOTALE'] = $costo_totale;

                        // Credito utente e saldo
                        $credito = (float)($_SESSION['CREDIT'] ?? 0);
                        $saldo   = $credito - $costo_totale;

                        // Riepilogo credito/saldo
                        echo "<tr><td colspan='3'>Credito disponibile</td>
                            <td>" . number_format($credito, 2, ',', '.') . " &euro;</td></tr>";

                        echo "<tr><td colspan='3'>Saldo dopo acquisto</td>
                            <td" . ($saldo < 0 ? " style='color:#b91c1c; font-weight:bold;'" : "") . ">" .
                                number_format($saldo, 2, ',', '.') . " &euro;</td></tr>";

                        // Riga per i pulsanti
                        echo "<tr><td colspan='4' style='text-align:center;'>";

                        // Reset: svuota selezione e torna a DOMANDA
                        echo "<form method='GET' action='conferma.php' style='display:inline-block; margin:0 5px;'>
                                <input type='submit' name='cancellaTuttoCarrello' value='Reset'>
                            </form>";

                        if ($costo_totale > $credito) {
                            // Fondi insufficienti
                            echo "<span style='color:#b91c1c; font-weight:bold; margin:0 10px;'>Credito insufficiente</span>";
                            echo "<form method='GET' action='domanda.php' style='display:inline-block; margin:0 5px;'>
                                    <input type='submit' name='tornaIndietro' value='Indietro'>
                                </form>";
                        } else {
                            // Acquisto possibile
                            echo "<form method='GET' action='fine.php' style='display:inline-block; margin:0 5px;'>
                                    <input type='submit' name='concludiPagamento' value='Concludi'>
                                </form>";
                        }

                        echo "</td></tr>";

                    }

                    mysqli_stmt_close($stmt);
                    mysqli_close($con);
                    

                ?>

            </table>




                    
            <?php
                        }
                    }
                } else {
                    echo "<p>Errore - Dati mancanti.</p>\n";
                }
            ?> 

            <p class="move"><a href='domanda.php'>Torna alla pagina precedente.</a></p>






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