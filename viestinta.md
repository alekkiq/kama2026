# Verkkosivun ohjeistus viestintävastaaville ja muille sisällöntuottajille

Tämä ohje koskee KaMA-sivuston sisällön tuottamista ja ylläpitämistä WordPressin hallintapaneelissa. Se perustuu teeman varsinaiseen toimintaan, joten seuraa tässä kuvattuja sisältötyyppejä, kenttiä ja valikkoja.

## 1. Sisäänkirjautuminen ja kieliversiot

Kirjaudu WordPressin hallintaan sivuston `/wp-admin/`-osoitteesta viestinnän omilla tunnuksilla. Oikeudet voivat rajoittaa, mitä toimintoja näet.

Sivusto on kaksikielinen: suomi ja englanti. Tee molemmille kielille omat versiot kaikille julkaisuille (artikkelit + tapahtumat), älä jätä suomenkielistä tekstiä englanninkieliseksi. Käytännössä tämä tarkoittaa saman artikkelin/tapahtuman luomista kahteen kertaan eri kielillä. Kirjaudu ensin oikealle kielelle WordPressin kielivalinnalla tai käytä sivuston kielilinkkejä.

### Yhdisteltävät rinnakkaissivut

Käytä Polylangin kieliyhteyttä ja yhdistä suomen- ja englanninkieliset versiot toisiinsa. Julkaisun, sivun tai tapahtuman kielelle ei tule automaattisesti vaihtaa sisältöä toiseen: Polylang käyttää erillisiä tietueita.

Tämä näkyy artikkeli/tapahtuma/sivu -listauksessa. Oikeassa laidassa näkyvä sarake, jossa näkyvät Suomen ja Englannin liput, näyttää että onko tietylle artikkelille/sivulle/tapahtumalle tehty käännös. Oletuskielenä on Suomi, joten artikkelin/sivun/tapahtuman luonnin jälkeen on syytä tehdä englanninkielinen versio kyseisestä julkaisusta.

Hallintapaneelin kieliä ja kieliversioita hallitaan normaalisti Polylangin kautta. Sivuston päävalikko, alasivunavigaatio, kielivalinta, liiteryhmien otsikot, banneri ja useimmat käyttöliittymätekstit on käännettävä erikseen.

> Huom: linkitä tapahtumat, julkaisut ja sivut oikeisiin kieliversioihinsa. Muista yhdistää myös valikkonimet ja -kohteet, jos sama kohde on käytössä molemmilla kielillä.

## 2. Julkaisut

Julkaisut ovat tavanomaisia uutisia, tiedotteita, kokouskutsuja, kannanottoja jne. liittyviä juttuja tai muita artikkeleita.

### Julkaisun luonti

1. Valitse vasemmasta valikosta **Artikkelit**
2. Paina **Lisää artikkeli**.
3. Kirjoita otsikko, ja haluamasi sisältö otsikon alla olevaan Wysiwyg-editoriin. 
4. Täytä oikeanpuoleiset tai sivun sisällön yhteydessä olevat asetukset, kuten julkaisun kategoria, avainsanat sekä kuva (Artikkelikuva).
5. Ennen julkaisua, juttua voi tarkastella klikkaamalla oikeassa laidassa "Julkaise" ryhmässä sijaitsevaa "Esikatsele" -painiketta.
6. Jutun voi julkaista joko heti, tai ajoittaa myöhemmälle ajankohdalle oikean puolen paneelista.

Sivuista poiketen julkaisut käyttävät klassista tekstieditoria (wysiwyg): älä odota lohkoeditorin toimintojen olevan käytettävissä. Sisältö voidaan muokata normaalilla editorilla ja teeman sallituilla WordPress-lohkoilla.

### Suositellut kentät

- **Otsikko:** selkeä ja tarpeeksi kuvaava. Älä kirjoita loppuun “- KaMA”.
- **Sisältö:** osioi teksti leipätekstin ja otsikoiden avulla.
- **Kategoriat:** käytä vain soveltuvia olemassa olevia kategorioita. Kategoria näkyy etusivun “Ajankohtaista” -lohkossa, jos järjestelmä saa tiedon siitä.
- **Avainsanat:** käytä avainsanoja harvakseltaan ja johdonmukaisesti. Avainsanat näkyvät julkaisusivun lopussa.
- **Artikkelikuva:** käytä mielellään vaakakuvaa (4:3, 1.91/1 yms.). Kuvan tulisi olla laadukas, oikean kuvansaannin omaava ja riittävän korkea. Teema käyttää artikkeliheron taustana tätä kuvaa (tai yleistä teeman kuvaa, jos kuvakuvaa ei ole).
- **Julkaisun kirjoittaja:** valitse sisältökentän alapuolella olevasta listasta haluttu hallituslainen. Kentän voi myös jättää tyhjäksi, jos jutulle ei ole "sopivaa" julkaisijaa hallituksesta, vaan juttu on "yleisluontoinen"

Julkaisun kirjoittajaksi voidaan valita vain "Hallituksen jäsenet"-kokonaisuuteen tallennettu henkilö. Esimerkki: kokouskutsu → puheenjohtaja, tapahtuman esittely → tapahtumavastaava. Jos kenttä jätetään tyhjäksi, julkaisun riveillä näytetään vain julkaisupäivä.

Kommentointi ja versiot on poistettu käytöstä kirjoittamisen kannalta. Kommentteja ei tarvitse lisätä tai hallita.

### Liitteet

Julkaisuilla ja tapahtumilla on oma **Liitteet**-laatiko. Siellä voit ryhmitellä tiedostot esimerkiksi “Kokouspöytäkirjat”, “Sääntömuutokset” ja “Esityslomakkeet” yms.

1. Paina **Lisää liiteryhmä**.
2. Anna ryhmälle nimi (esim. Talousarvio).
3. Paina **Lisää tiedostoja ryhmään**.
4. Valitse halutut liitetiedostot (tai lataa uusia tiedostoja) mediakirjastosta.
5. Voit lisätä useita tiedostoja ryhmään.
6. Tallenna julkaisu.

Liitteet näytetään julkaisun lopussa avattavissa ryhmissä. PDF-tiedostolle näytetään esikatselu laajemmissa näkymissä. Käytä tiedostonimeä otsikkona mediakirjastossa, koska se näytetään sivulla.

## 3. Tapahtumat

Tapahtumat näkyvät omalla sivullaan ja osana kalenteria.

### Tapahtuman luonti

1. Valitse vasemmasta valikosta **Tapahtumat**.
2. Paina **Lisää uusi tapahtuma**.
3. Anna tapahtuman nimi.
4. Kirjoita tapahtuman kuvaus sisällössä.
5. Lisää tapahtumakuva (oikeassa laidassa kohdassa "Kuva").
6. Täytä päivämäärä-, aika-, sijainti- ja liputuskentät.
7. Valitse tapahtumatyyppi (approt, sitsit jne.).
8. Yhdistä tapahtuman suomen- ja englanninkielinen versio Polylangissa.
9. Tallenna tai julkaise. Myös tapahtumien julkaisun pystyy ajastamaan.

Kuten artikkelit, tapahtumat käyttävät klassista editoria, eivät lohkoeditorin lisävalintoja.

### Tapahtumakentät

- **Kuva:** esitettävä tapahtumaotsikon alla, samassa järjestelyssä kuin artikkelissa.
- **Tapahtuman tyyppi:** valitse lomakkeessa ehdotettu tapahtumatyyppi. Tapahtumatyypit ovat järjestelmällisiä kategorioita, eivät vapaasti vaihtuvia kuvia tai omia tekstejä.
- **Päivämäärä:** Tapahtuman alkupäivä.
- **Koko päivä:** älä täytä kellonaikoja, jos tapahtuma kestää koko päivän.
- **Kestää useamman päivän:** valitse vain, jos on olemassa myös lopetuspäivä.
- **Lopetuspäivämäärä:** näkyy vain usean päivän tapahtumalle.
- **Aloitusaika / lopetusaika:** näytetään tapahtumasivulla muotoon HH.MM–HH.MM.
- **Sijainti:** esimerkiksi “Malmin VPK, Askartie 8 Helsinki”.
- **Kuvaus:** lyhyt kalenterikuvaus. Tämä ei korvaa varsinaista tapahtuman sisältösivua.
- **Kide-linkki:** lisää lippusi tai tapahtumasi linkki. Kenttä näyttää liputuksen linkkinä kalenterissa, kun lippusivulle on linkki.
- **Julkaisun kirjoittaja:** valinnainen hallituslainen nimissä julkaisemiseen. Tapahtumien kannalta ei niin tärkeä, mutta voi merkitä esim. tapahtuman vastuuhenkilön.

Tapahtuman kalenteriaika tulee ACF-kentistä, ei pelkästään otsikosta tai leipätekstistä. Lopetuspäivä ei saa olla alkua ennen.

## 4. Kalenterimerkinnät

Kalenterimerkinnät ovat sisällönhallinnan oma tapa lisätä kalenteriin sulkuja, muutettuja aukioloaikoja, määräaikoja tai muita merkintöjä. Ne eivät ole oma sivustolinkki.

Avaa ne valikosta **Tapahtumat → Muut kalenterimerkinnät**.

1. Paina **Lisää uusi kalenterimerkintä**.
2. Kirjoita otsikko.
3. Valitse merkintätyyppi: **Suljettu**, **Muutetut aukioloajat**, **Määräaika** tai **Muu**.
4. Täytä kalenterin päivämäärä- ja aikakentät.
5. Kirjoita lyhyt kuvaus.
6. Julkaise merkintä.

Merkinnät ovat käännettävissä kieliversioiksi. Älä muuta valmiiden merkintätyyppien tunnuksia tai slugeja, sillä ne ohjaavat kalenterin väritystä ja nimetystä.

Nämä merkinnät näkyvät myös automaattisesti lohkossa "Kalenteri" (mm. etusivulla). Tämän sisältötyypin alle on hyvä merkata "pienempiä" tapahtumia, kuten ketutuskeksejä jne. Varsinaiset opiskelijatapahtumat tulee aina lisätä omana "Tapahtumat" juttuna.  

### Kalenterin käytös

Kalenteri näyttää:

- tapahtumat,
- kalenterimerkinnät,
- toimiston aukiolopäivystykset (Yhdistyksen yleiset tiedot > Toimiston aukioloajat),
- jopa usean päivän merkinnät jokaiselle niiden päivälle.

Kalenteri on rajoitettu nykyiseen kuukauttiin sekä kolmeen edelliseen ja kuuteen tulevaan kuukauteen. Menneet päivät ovat vain informatiivisia, tulevat päivät voi avata. Asetusten muutoksen jälkeen kalenteri päivittyy automaattisesti välimuistia uudistamalla.

## 5. Hallituksen jäsenet

Hallituksen jäsenet ovat erillinen sisältötyyppi. Ne näkyvät hallituslohkon kautta, eivät omilla julkaisusivuillaan.

Hallituksen vaihtuessa on syytä merkitä jokaisen olemassaolevan hallituksen jäsenen "On kuluvan vuoden hallituksen jäsen" pois, sekä lisätä jokaiselle uudelle hallituslaiselle oma sivu. Täten "Hallituksen jäsenet" lohko osaa näyttää aina oikeat ajantasaiset hallituslaiset.

### Jäsenen luonti

1. Valitse **Hallituksen jäsenet → Lisää uusi jäsen**.
2. Kirjoita koko nimi otsikkoon muodossa “Etunimi Sukunimi”.
3. Lisää **Kuva**: keskitetty, pystysuuntainen tai neliömäinen muotokuva toimii parhaiten.
4. Valitse **Rooli**: puheenjohtaja, varapuheenjohtaja, taloudenhoitaja, varajäsen, maskotti tai muu hallitusrooli. Uusia rooleja on myös mahdollista luoda.
5. Rastita **On kuluvan vuoden hallituksen jäsen (tai varajäsen)**.
6. Tallenna tai julkaise.

Kun hallituskautta vaihdetaan, poista entisiltä jäseniltä rasti “Nykyinen hallitus” -kentästä. He poistuvat hallituslohkon listasta mutta eivät häviä tietokannasta.

### Järjestyksestä

Hallituslohko järjestää jäsenet automaattisesti:

1. Puheenjohtajisto,
2. Muu hallitus,
3. Varajäsenet,
4. Maskotti.

Puheenjohtajisto järjestetään puheenjohtajan, varapuheenjohtajan ja varastonhoitajan mukaan. Muissa ryhmissä järjestys tehdään sukunimen perusteella aakkosjärjestyksessä.

### Hallitusroolit ja kuvaukset

Valitse **Hallituksen jäsenet → Roolit**. Muokkaa roolin nimeä ja kuvausta. Kuvaukset näkyvät “Hallitusroolit & kuvaukset” -lohkossa. Roolin kuvaus voi sisältää tehtävän vastuualueen yleisen selityksen.

Roolien säilytettävien tunnuksien – kuten `chairperson`, `vice-chairperson`, `treasurer`, `deputy-member` ja `mascot` – muuttaminen ei ole sisällönhallijan tehtävä. Ne ohjaavat automaattista järjestystä.

## 6. Yhteistyökumppanit

Yhteistyökumppanit ovat erillisiä tietueita, joita teema voi käyttää yhteistyölogojen tai kumppanilistan yhteydessä.

**Verkkosivuston julkaisun yhteydessä tämä ominaisuus ei ole vielä missään käytössä! Tulevaisuudessa voisi harkita jonkinnäköistä "yhteistyökumppanit" karusellia yms.**

1. Valitse **Yhteistyökumppanit → Lisää uusi**.
2. Kirjoita kumppanin nimi otsikkoon.
3. Lisää kumppanin logo kenttään **Logo**.
4. Valitse yksi tai useampi **Yhteistyötyyppi** tai lisää uusi tyyppi.
5. Tallenna.

Logolle kannattaa valita läpinäkyvä, korkearesoluutioinen ja esimerkiksi 1:1 tai vaakasuuntainen tiedosto. Älä käytä pientä kuvaruutukaappausnäkymää.

## 7. Sivut

Sivut rakentuvat editorin sisällöstä ja sivuston valikkorakenteesta.

### Sivun luonti ja muokkaus

1. Valitse **Sivut → Lisää uusi**.
2. Anna otsikko.
3. Lisää sisältö lohkoeditorilla.
4. Tarkista sivun päävalikon paikka ja vanhempi-sivu asetuksista.
5. Julkaise ja yhdistä kieliversio Polylangissa.

Sivun yläosassa näkyy sivuheron otsikko ja leipäteksti. Sivun sisällön artikkeliä ympäröi sivun otsikon ja alasivunavigaation rakenne.

### Sivun viereinen valikko

Sivut käyttävät päävalikon rakennetta. Vasemman sivuvalikon muodostavat päävalikon kohteet ja niiden alavalikot. Sivun pitäisi yleensä olla osa kokonaisvalikkorakennetta, jotta siihen saadaan automaattinen alasivunavigaatio.

Jos sivun näkymässä on sivupalkki, sen yläkategorian rakenne tulee **Ulkoasu → Valikot → Päävalikko** -asetuksesta. Sivupalkissa näkyy koko sen osion alasivuhierarkia.

## 8. Valikot

Valikot hallitaan **Ulkoasu → Valikot** -kohdasta.

Teema käyttää neljää valikkopaikkaa:

- **Primary menu**: ylävalikko, mobiilivalikko ja sivujen alasivunavigaatio.
- **Policy menu**: käytäntö- ja ohjesivujen linkkilistalle, jos sitä käytetään sivustolla.
- **Side menu**: erillinen sivun sivupalkkireservaatti.
- **Socials menu**: sosiaalisen median kuvakkeet alatunnisteessa.

Valintojen ei tarvitse olla vain sivuja: kohteena voi olla ulkoinen osoite. Avaaminen uudessa välilehdessä sovitaan menukohteen asetuksissa.

### Sosiaalisen median ACF-asetus

Sosiaalisen median menukohteelle valitaan **Alusta**:

- Instagram
- LinkTree
- Discord
- TikTok
- Kide.app

Valinta määrittää, mikä kuvake ja logotyyli näytetään. Linkin osoite annetaan valikon Kohde/URL-kentässä.

### Uudet kieliversiot valikoissa

Polylangissa kannattaa luoda molemmille kielille omat valikot tai käyttää kieliyhteyksiä, mutta samaa valikkopaikkaa voi käyttää eri kieliversioissa, jos Polylangissa on valikon kääntäminen määritelty. Tarkista valikosta aina selaimessa ja molemmilla kielillä.

## 9. Ilmoitusbanneri

Ilmoitusbanneri asetetaan hallintapaneelin **Ilmoitusbanneri**-sivulta.

Banneria kuuluu käyttää vain erittäin ajankohtaisiin, tärkeisiin ilmoitusasioihin, kuten syksyllä hallitushakulomakkeen ilmoittamiseen heti sivuston alussa.

- **Näytä banneri:** aktivoi tai poista banneri.
- **Teksti (FI / EN):** molemmat kieliversiot.
- **Linkin osoite:** valinnainen. Jos tyhjä, koko banneri ei toimi linkkinä.
- **Ulkoinen linkki:** rasti, jos kohde ei ole tällä sivustolla. Silloin linkki avautuu uudessa välilehdessä ja linkille lisätään turvallisuusasetukset.
- **Linkin teksti (FI / EN):** linkin näkyvä teksti.
- **Näytä alkaen:** valinnainen aloituspäivä.
- **Näytä asti:** valinnainen loppupäivä. Tämän päivän jälkeen banneri piilotetaan automaattisesti.

Jos tekstiä ei anneta valitulle kielelle, järjestelmä yrittää käyttää englanninkielistä tekstiä FI-versiolle. Täytä kuitenkin molemmat versiot säännönmukaisesti.

## 10. Yhdistyksen yhteystiedot ja laskutustiedot

Asetukset löytyvät vasemman valikon **Yhdistyksen yleiset tiedot** -kohdasta.

### Yhteystiedot

Syötä englanninkielinen tai suomenkielinen käyttöliittymään sopivat tiedot:

- Sähköpostiosoite
- Kampus ja tarkka sijainti kampuksella
- Katuosoite
- Postinumero
- Kaupunki

Yhteystiedot näytetään alatunnisteessa.

### Laskutustiedot

- Yhdistyksen nimi
- Y-tunnus
- Verkkolaskuosoite
- Välittäjä (nimi)
- Välittäjätunnus

Tämä osio on rakennettu laskutustiedoksi mutta ei ole tällä hetkellä näkyvissä footerissa.

## 11. Toimiston aukioloajat

Asetukset löytyvät **Yhdistyksen yleiset tiedot → Toimiston aukioloajat**.

Täytä:

- Lukukausi FI
- Lukukausi EN
- Montako näytetään korkeintaan (Footer)
- Alkaa
- Päättyy
- Päivämäärät

Päivämäärät annetaan yksi per rivi muodossa:

```text
2026-09-09
2026-09-24
2026-10-01
```

Järjestelmä hyväksyy vain `YYYY-MM-DD`-muotoiset päivät, poistaa duplikaatit ja siivoaa virheelliset rivit. Menneitä päiviä ei näytetä eikä tulevia päiviä näytetä kaaviossa, jos aikaa tai lukukautta ei ole asetettu.

Teeman footer näyttää lukukauden, enintään asetetun määrän tulevia toimistonpäiviä sekä yhteisen ajan. Kalenteri lisää toimiston aukioloajat myös kalenterinäkymään.

## 12. WordPress-lohkot

Lohkoeditorissa teema tarjoaa erillisen **KaMA teema** -lohkoluokan. Voit lisätä seuraavia lohkoja sivuille:

### Viimeisimmät julkaisut

Näyttää artikkelit ja/tai tapahtumat uusimmasta vanhimpaan.

Asetukset:

- **Sisältötyypit:** Julkaisut, Tapahtumat tai molemmat.
- **Julkaisujen määrä:** 3–15 kappaletta, 3:n välein. Jos määrä on yli 3, näyttö toimii karusellina.

Jos molemmissa kategorioissa ei ole julkaisua, lohko voi näyttää varoituksen tai jäädä tyhjäksi.

### Kalenteri

Näyttää kokonaisen kalenterin, kuukausinavigoinnin, toimiston aukioloajat, tapahtumat ja kalenterimerkinnät. Lohkossa ei ole erillisiä tekstikenttiä: tiedot tulevat tapahtumista, kalenterimerkinnöistä ja toimistoasetuksista.

### Hallituksen jäsenet

Näyttää kaikki hallituksenjäsenet, jotka on merkitty nykyiseen hallitukseen. Lohko käyttää automaattisesti jäsenten kuvia, nimiä ja rooleja.

### Hallitusroolit & kuvaukset

Näyttää roolit ja niiden kuvaukset. Kuvausten muokkaus tapahtuu **Hallituksen jäsenet → Roolit** -kohdasta.

## 13. Sisällön laatutarkistus

Aina ennen julkaisua tarkista:

- Otsikko on selkeä, oikeinkirjoitettu ja uniikki.
- Sisältö on jaettu loogisiin otsikoihin.
- Tekstiin lisätään vain merkitykselliset linkit.
- Kuvailla on alt-teksti, jos ne ovat sisällön kannalta merkityksellisiä.
- Kuvien oikeudet ja tiedostokoot ovat hyväksyttäviä.
- Ulkoiset linkit avautuvat uuteen välilehteen vain, kun se on käyttökelpoista.
- Julkaisun kieliversio on suomi tai englanti ja se on linkitetty rinnakkaiseen versioon.
- Tapahtuman päivämäärä, kellonaika ja sijainti ovat oikeat.
- Kalenterimerkinnän tyyppi ja lopetuspäivä ovat oikein.
- Yhteistyötyypin ja hallitustiedon päivitys ei poista vanhaa sisältöä vahingossa.
- Sivun, valikon ja bannerin suomi–englanti -pari on ajantasainen.
- Tarkista sivu sekä kännykässä että tietokoneella.

## 14. Yleiset kehitysvinkit

- Käytä luonnoksia yhteistyössä muiden sisällöntuottajien kanssa.
- Älä kopioi suomenkielistä tekstiä englanniksi ilman aitoa käännöstyötä.
- Älä käytä liikaa isoja tekstejä, kuten yhtä otsikkotasoa jokaiselle kappaleelle.
- Käytä kuvia vain oikeassa suhteessa: artikkeli- ja tapahtumakuva kannattaa tallentaa neliömäisenä vaakakuvana.
- Lataa tiedostot mediakirjastoon ja anna niille kuvaavat otsikot.
- Jos sivu ei näy oikeassa valikossa, tarkista sivun kieliversio, vanhempisivu ja päävalikon kohderakenne.
- Jos sisältö ei päivity kalenteriin, tarkista, että tapahtuma tai merkintä on julkaistu, päivämäärä on täytetty ja kieli on oikea.

## 15. Mitä ei tehdä ilman kehittäjää

Jätä sivuston tekniset asetukset koskematta, jos et tiedä niiden vaikutusta. Erityisesti:

- Älä muuta teeman tiedostoja.
- Älä muuta hallitusroolien slugeja.
- Älä poista tai vaihda kalenterimerkintätyyppien tunnuksia.
- Älä muuta “Yhdistyksen yleiset tiedot” -kenttien nimiä.
- Älä käytä toistuvia tiedostonimiä tai -otsikoita mediakirjastossa.
- Älä poista Polylangin kieliyhteyksiä vahingossa.
- Älä lisää epäluotettavia tai virheellisiä ulkoisia linkkejä.

Kun sivustoon tarvitaan uusi sisältötyyppi, uusi lohko tai uusi valikkopaikka, ota yhteyttä teeman ylläpitäjään.