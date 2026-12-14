<?php
require_once 'database_jokes.php';
$self = htmlspecialchars($_SERVER["PHP_SELF"]);
?>
<html>
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
        <title>Primer z bazo in knjižnico PDO</title>
    </head>
    <body>
        <?php
        if (isset($_GET["do"]) && $_GET["do"] == "add"): // VNOS -- ZASLONSKA MASKA
            ?>
            <h1>Dodajanje</h1>
            <form action="<?= htmlspecialchars($_SERVER["PHP_SELF"]) ?>" method="post">
                <input type="hidden" name="do" value="add" />
                Datum: <input type="text" name="joke_date" value="<?= date("Y-m-d") ?>" /><br />
                <textarea rows="8" cols="60" name="joke_text"></textarea><br />
                <input type="submit" value="Shrani" />
            </form>
            <?php
        elseif (isset($_GET["do"]) && $_GET["do"] == "edit"): // UREJANJE -- ZASLONSKA MASKA
            ?>
            <h1>Urejanje</h1>
            <?php
            /* TODO: Naložite podatke iz baze
             * Namigi: 
             * - ID preberite iz globalne spremenljivke $_GET
             * - in ga uporabite, da iz PB naložite vsebino šale
             */

            $id =  $_GET["id"];
            $joke = DBJokes::get($id);
            $date = htmlspecialchars($joke["joke_date"]);
            $text = htmlspecialchars($joke["joke_text"]);
            
            ?>
            <h2>Urejanje zapisa id = <?= htmlspecialchars($id) ?></h2>
            <form action="<?= htmlspecialchars($_SERVER["PHP_SELF"]) ?>" method="post">
                <input type="hidden" name="id" value="<?= htmlspecialchars($id) ?>" />
                <input type="hidden" name="do" value="edit" />
                Datum: <input type="text" name="joke_date" value="<?= $date ?>" /><br />
                <textarea rows="8" cols="60" name="joke_text"><?= $text ?></textarea><br />
                <input type="submit" value="Shrani" />
            </form>

            <h2>Izbris zapisa</h2>
            <form action="<?= htmlspecialchars($_SERVER["PHP_SELF"]) ?>" method="post">
                <input type="hidden" name="id" value="<?= htmlspecialchars($id) ?>" />
                <input type="hidden" name="do" value="delete" />
                <input type="submit" value="Briši" />
            </form>		
            <?php
        elseif (isset($_POST["do"]) && $_POST["do"] == "delete"): // BRISANJE -- SQL
            ?>
            <h1>Brisanje zapisa</h1>
            <?php
            try {
                DBJokes::delete($_POST["id"]);
                echo "<p>Šala uspešno odstranjena. <a href='$self'>Na prvo stran.</a></p>";
            } catch (Exception $e) {
                echo "<p>Napaka pri brisanju: ". htmlspecialchars($e->getMessage()) . ".</p>";
            }
            
        elseif (isset($_POST["do"]) && $_POST["do"] == "add"):
            ?>
            <h1>Dodajanje zapisa</h1>
            <?php
            try {
                DBJokes::insert($_POST["joke_date"], $_POST["joke_text"]);
                echo "<p>Šala uspešno dodana. <a href='$self'>Na prvo stran.</a></p>";
            } catch (Exception $e) {
                echo "<p>Napaka pri dodajanju: ". htmlspecialchars($e->getMessage()) . ".</p>";
            }
            
        elseif (isset($_POST["do"]) && $_POST["do"] == "edit"):
            ?>
            <h1>Urejanje zapisa</h1>
            <?php
            try {
                DBJokes::update(
                    $_POST["id"],
                    $_POST["joke_date"],
                    $_POST["joke_text"]
                );
                echo "<p>Šala uspešno posodobljena. <a href='$self'>Na prvo stran.</a></p>";
            } catch (Exception $e) {
                echo "<p>Napaka pri urejanju: ". htmlspecialchars($e->getMessage()) . ".</p>";
            }
        // PRIKAZ VSEH ZAPISOV
        else:
            ?>
            <h1>Vse šale</h1>
            <h2><a href="<?= htmlspecialchars($_SERVER["PHP_SELF"] . "?do=add") ?>">Dodajanje šal</a></h2>
            <?php
            try {
                $allJokes = DBJokes::getAll();
            } catch (Exception $e) {
                echo "<p>Prislo je do napake: ". htmlspecialchars($e->getMessage()) . ".</p>";
            }

            foreach ($allJokes as $key => $row) {
                $url = htmlspecialchars($_SERVER["PHP_SELF"] . "?do=edit&id=" . $row["id"]);
                $date = htmlspecialchars($row["joke_date"]);
                $text = htmlspecialchars($row["joke_text"]);

                echo "<p><b>$date</b>. $text [<a href='$url'>Uredi</a>]";
            }
        endif;
        ?>
    </body>
</html>
