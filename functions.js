"use strict";

function mostraForm(tipo) {
    //document.getElementById("form_azienda").style.display = (tipo === "azienda") ? "block" : "none";
    //Se tipo è "azienda", imposta lo stile display del form con ID form_azienda a "block" → visibile
    //Altrimenti lo mette a "none" → nascosto
  document.getElementById("formRegistrazioneAzienda").style.display = (tipo === "azienda") ? "block" : "none";
  document.getElementById("formRegistrazioneArtigiano").style.display = (tipo === "artigiano") ? "block" : "none";
}

function validaFormAzienda(ragione,indirizzo,username,password){
    const regRagione = /^[A-ZÀ-ÖØ-Ý](?:[A-Za-zÀ-ÖØ-öø-ÿ0-9 &]{0,29})$/;
    //messo quel [1-9] per evitare di mettere per esempio "Corso Italia 0", in quanto non dovrebbe esistere un via che inizi con zero
    //Ho messo come nell'esercitaizione 9.4/9.5 tutti i caratteri, essendo un sito con l'idea di essere internazione in tutto il mondo/Europa
    //Potrebbe contenere Citta con caratteri diversi da quelli Italiani
    const regIndirizzo = /^(Via|Corso) [A-Za-zÀ-ÖØ-öø-ÿ\s\']+ [1-9]\d{0,2}, [A-ZÀ-ÖØ-Ý][a-zà-öø-ÿ]+$/;
    const regUsername = /^[A-Z][A-Za-z\d\-_]{3,9}$/;
    //come nelle esercitazione 9.6, ho usato dei LOOKHEAD per i requisiti in cui serve "ALMENO un detereminato elemento"
    const regPassword = /^(?=.*[\d])(?=.*[A-Z])(?=.*[a-z])((?=.*[\.;+=]))[A-Za-z\d\.;+=]{8,16}$/;
    
    let campiMancanti = "" ;

    if(ragione.trim() === "") campiMancanti += "RAGIONE SOCIALE\n";
    else if(!regRagione.test(ragione)){
        alert("FORMATO RAGIONE NON VALIDO, DEVE CONTENERE SOLO \"lettere, numeri, spazio, &\" e iniziare con la Lettera MAIUSCOLA");
        return false;
    }

    if(indirizzo.trim() === "") campiMancanti += "INDIRIZZO\n";
    else if(!regIndirizzo.test(indirizzo)){
        alert("FORMATO INDIRIZZO NON VALIDO.\nIL FORMATO DEV'ESSERE \"Via/Corso  nome  numeroCivico,  Città\"");
        return false;
    }

    if(username.trim() === "") campiMancanti += "USERNAME\n";
    else if(!regUsername.test(username)){
        alert("FORMATO USERNAME NON VALIDO, DEVE CONTENERE SOLO \"lettere, numeri, -, _\" e iniziare con la Lettera MAIUSCOLA ");
        return false;
    }

    if(password.trim() === "") campiMancanti += "PASSWORD\n";
    else if(!regPassword.test(password)){
        alert("FORMATO PASSWORD NON VALIDO, DEVE CONTENERE SOLO \"lettere, numeri, . ; + =\" E AVERE:\nALMENO 1 LETTERA MINUSCOLA\nALMENO 1 LETTERA MAIUSCOLA\nALMENO 1 NUMERO\n1 CARATTERE SPECIALE TRA QUELLI ELENCATI(.;+=) ");
        return false;
    }

    if(campiMancanti != ""){
        alert("NON HAI INSERITO I SEGUENTI CAMPI : \n" + campiMancanti);
        return false;
    }

    return true;
}



function validaFormArtigiano(nome,cognome,dataNascita,credito,indirizzo,username,password){

    const regNome = /^[A-Z][\sA-Za-z]{3,13}$/;
    //Qui ho pensato ci potessero essere anche cognomi composti da due parole tipo (de Luca, del Mastro)
    const regCognome = /^(?=.*[A-Z])[A-Za-zÀ-ÖØ-öø-ÿ\s\']{4,16}$/;
    const regDataNascita  = /^\d{4}-(0?[1-9]|1[0-2])-(0?[1-9]|[12]\d|3[01])$/;
    //in questo modo dico di voler il formato in cui bisogna specificare nel caso di soli centesimi (esempio: 0.95)
    //oppure direttamente una cifra qualsiasi (1234.75) senza metttere lo zero prima
    const regCredito = /^(0|[1-9]\d*)\.\d[05]$/;

    //stesse Regular expression di prima 
    const regIndirizzo = /^(?=.{1,30}$)(Via|Corso) [A-Za-zÀ-ÖØ-öø-ÿ\s\']+ [1-9]\d{0,2}, [A-ZÀ-ÖØ-Ý][a-zà-öø-ÿ]+$/;
    const regUsername = /^[A-Z][A-Za-z\d\-_]{3,9}$/;
    const regPassword = /^(?=.*[\d])(?=.*[A-Z])(?=.*[a-z])((?=.*[\.;+=]))[A-Za-z\d\.;+=]{8,16}$/;
    
    let campiMancanti = "" ;


    if(nome.trim() === "") campiMancanti += "NOME\n";
    else if(!regNome.test(nome)){
        alert("FORMATO NOME NON VALIDO.\nIL FORMATO ACCETTA DA UN minimo di 4 caratteri a MASSIMO 14.\nCARATTERI ACCETTABILI SONO SOLO LETTERE E SPAZI");
        return false;
    }

    if(cognome.trim() === "") campiMancanti += "COGNOME\n";
    else if(!regCognome.test(cognome)){
        alert("FORMATO COGNOME NON VALIDO.\nIL FORMATO ACCETTA DA UN minimo di 4 caratteri a MASSIMO 16.\nCARATTERI ACCETTABILI SONO SOLO LETTERE E SPAZI E APOSTROFO\"'\" ");
        return false;
    }

    if(dataNascita.trim() === "") campiMancanti += "DATA DI NASCITA\n";
    else if(!regDataNascita.test(dataNascita)){
        alert("FORMATO DATA DI NASCITA NON VALIDO.\nIL FORMATO DEVE ESSERE \“aaaa-mm-gg\”.\nSI PUO ANCHE OMETTERE LO ZERO IN POSIZIONE PIU SIGNIFICATIVA PER IL MESE E IL GIORNO(esempio: 2002-4-4) ");
        return false;
    }

    if(credito.trim() === "") campiMancanti += "CREDITO\n";
    else if(!regCredito.test(credito)){
        alert("FORMATO CREDITO NON VALIDO.\nIL FORMATO DEVE ESSERE \"numeroIntero.XX\" \nNON METTERE LO ZERO PRIMA DELLE CIFRE A MENO CHE NON SI ABBIANO SOLO CENTESIMI (esempio: 0.95  ok) (esempio: 087.95 NON VA BENE)");
        return false;
    }

    if(indirizzo.trim() === "") campiMancanti += "INDIRIZZO\n";
    else if(!regIndirizzo.test(indirizzo)){
        alert("FORMATO INDIRIZZO NON VALIDO.\nIL FORMATO DEV'ESSERE \“Via/Corso  nome  numeroCivico,  Città\”");
        return false;
    }

    if(username.trim() === "") campiMancanti += "USERNAME\n";
    else if(!regUsername.test(username)){
        alert("FORMATO USERNAME NON VALIDO, DEVE CONTENERE SOLO \"lettere,numeri,-,_\" e iniziare con la Lettera MAIUSCOLA ");
        return false;
    }

    if(password.trim() === "") campiMancanti += "PASSWORD\n";
    else if(!regPassword.test(password)){
        alert("FORMATO PASSWORD NON VALIDO, DEVE CONTENERE SOLO \"lettere, numeri, . ; + =\" E AVERE:\nALMENO 1 LETTERA MINUSCOLA\nALMENO 1 LETTERA MAIUSCOLA\nALMENO 1 NUMERO\n1 CARATTERE SPECIALE TRA QUELLI ELENCATI(.;+=) ");
        return false;
    }

    if(campiMancanti != ""){
        alert("NON HAI INSERITO I SEGUENTI CAMPI : \n" + campiMancanti);
        return false;
    }

    return true;
}

function mostraDueCifre(numero){
    //condizione ? valore_se_vero : valore_se_falso;

    return numero < 10 ? "0" + numero : numero;
}


function validaFiltroData(data){

    const regDataNascita  = /^\d{4}-(0?[1-9]|1[0-2])-(0?[1-9]|[12]\d|3[01])$/;

    if(data.trim() === "") alert("NON HAI INSERITO NESSUNA DATA PER FILTRARE");
    else if(!regDataNascita.test(data)){
        alert("FORMATO DATA NON VALIDO.\nIL FORMATO DEVE ESSERE \“aaaa-mm-gg\”.\nSI PUO ANCHE OMETTERE LO ZERO IN POSIZIONE PIU SIGNIFICATIVA PER IL MESE E IL GIORNO(esempio: 2002-4-4) ");
        return false;
    }

    return true;
}

function validaAggiungiMateriale(nome,descrizione,data,quantita,costo){

    const regNome = /^(?=.{10,40}$)[A-Za-z0-9\s]+$/;
    // Descrizione: qualunque carattere, max 250
    //serve se vuoi che il punto (.) catturi anche gli “a capo”.
    const regDescrizione = /^.{1,250}$/;
    const regData  = /^\d{4}-(0?[1-9]|1[0-2])-(0?[1-9]|[12]\d|3[01])$/;
    const regQuantita = /^[1-9]\d*$/;
    //NON PERMETTE "O" oppure "0.00"
    // accetta centesimi con multipli di 5 e anche un intero normale senza la parte decimale tipo per 123 senza aggiungere 123.00
    const regCosto = /^(?:[1-9]\d*(?:\.\d[05])?|0\.(?:0[5]|[1-9][05]))$/;

    let campiMancanti = "" ;

    if(nome.trim() === "") campiMancanti += "NOME\n";
    else if(!regNome.test(nome)){
        alert("FORMATO NOME NON VALIDO, nome deve essere una stringa di minimo 10 e massimo 40 caratteri, con solo lettere, numeri e spazi come caratteri accettabili;");
        return false;
    }

    if(descrizione.trim() === "") campiMancanti += "DESCRIZIONE DEL MATERIALE\n";
    else if(!regDescrizione.test(descrizione)){
        alert("FORMATO DESCRIZIONE DEL MATERIALE NON VALIDO, descrizione deve essere una stringa libera di massimo 250 caratteri;");
        return false;
    }

    if(data.trim() === "") campiMancanti += "DATA\n";
    else if(!regData.test(data)){
        alert("FORMATO DATA NON VALIDO.\nIL FORMATO DEVE ESSERE \“aaaa-mm-gg\”.\nSI PUO ANCHE OMETTERE LO ZERO IN POSIZIONE PIU SIGNIFICATIVA PER IL MESE E IL GIORNO(esempio: 2002-4-4) ");
        return false;
    }

    if(quantita.trim() === "") campiMancanti += "QUANTITA\n";
    else if(!regQuantita.test(quantita)){
        alert("FORMATO QUANTITA NON VALIDO.\nquantità deve essere un numero intero che indichi la quantità ancora disponibile; ");
        return false;
    }

    if(costo.trim() === "") campiMancanti += "COSTO\n";
    else if(!regCosto.test(costo)){
        alert("FORMATO COSTO NON VALIDO.\ncosto deve essere il costo espresso in euro, con la precisione dei centesimi (ma come valori ammissibili nei centesimi sono ammissibili solo multipli di 5, ad esempio 5,25 euro è un valore valido, 12,34 no)");
        return false;
    }

    if(campiMancanti != ""){
        alert("NON HAI INSERITO I SEGUENTI CAMPI : \n" + campiMancanti);
        return false;
    }

    return true;

}

function checkInt(form)
{
    regex = /^\d+$/;
    almenoUnElementoMaggioreDiZero = false;
    
    for(i = 0; i<form.length; ++i) {
        if( form.elements[i].type != 'submit' && form.elements[i].type != 'reset' ) {
            if(!regex.test(form.elements[i].value))
            {
                alert("Errore - Formato dati non corretto, attesi numeri interi positivi naturali");
                return false;
            }
            if(form.elements[i].value > 0)
            {
                almenoUnElementoMaggioreDiZero = true;
            }
        }
    }
    
    if(!almenoUnElementoMaggioreDiZero) 
    {
        alert("Errore - Almeno un prodotto deve avere una quantita' maggiore di zero");
        return false;
    }    
    return true;
}