<?php
// Function to compare scores for sorting
function compare_scores_desc($a, $b) {
    if ($a['score'] == $b['score']) return 0;
    return ($a['score'] < $b['score']) ? 1 : -1;
}

$xml_path = '../club.xml';
$message = "";

// Handle form submission (Inscription)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'inscription') {
    $concoursId = $_POST['concours'];
    $membreId = $_POST['membre'];
    $complexite = $_POST['complexite'];
    $temps = $_POST['temps'];

    if (file_exists($xml_path)) {
        $xml = simplexml_load_file($xml_path);
        
        $targetConcours = null;
        foreach ($xml->concours->concours as $c) {
            if ((string)$c['id'] === $concoursId) {
                $targetConcours = $c;
                break;
            }
        }

        if ($targetConcours) {
            $participant = $targetConcours->participants->addChild('participant');
            $participant->addAttribute('membreRef', $membreId);
            $participant->addChild('complexite', $complexite);
            $participant->addChild('tempsExecution', $temps);

            $dom = dom_import_simplexml($xml)->ownerDocument;
            $dom->formatOutput = true;
            $dom->save($xml_path);
            $message = "Inscription réussie et sauvegardée !";
        }
    }
}

// Load XML for display
$xml = simplexml_load_file($xml_path);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Club Info_Tech - Gestion des Concours</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<header>
    <h1>🏆 Club Info_Tech - Gestion des Concours</h1>
</header>

<main>
    <?php if($message): ?>
        <div class="alert"><?= $message ?></div>
    <?php endif; ?>

    <section>
        <h2>📅 Liste des Concours Disponibles</h2>
        <table>
            <tr>
                <th>Titre</th>
                <th>Date</th>
                <th>Catégorie</th>
                <th>Coefficient</th>
            </tr>
            <?php foreach ($xml->concours->concours as $c): 
                // Find Category Name
                $catName = "";
                foreach($xml->categories->categorie as $cat) {
                    if((string)$cat['id'] == (string)$c->categorieRef) {
                        $catName = (string)$cat['libelle'];
                    }
                }
            ?>
            <tr>
                <td><?= $c->titre ?></td>
                <td><?= $c->date ?></td>
                <td><span class="badge"><?= $catName ?></span></td>
                <td><?= $c->coefficient ?></td>
            </tr>
            <?php endforeach; ?>
        </table>
    </section>

    <section id="results-anchor">
        <h2>🥇 Résultats des Concours</h2>
        <form method="GET" action="index.php#results-anchor" class="inline-form">
            <select name="view_concours">
                <?php foreach ($xml->concours->concours as $c): ?>
                    <option value="<?= $c['id'] ?>" <?= (isset($_GET['view_concours']) && $_GET['view_concours'] == $c['id']) ? 'selected' : '' ?>>
                        <?= $c->titre ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn-primary">Afficher résultats</button>
        </form>

        <?php
        if(isset($_GET['view_concours'])) {
            $view_id = $_GET['view_concours'];
            $results = [];
            foreach ($xml->concours->concours as $c) {
                if ((string)$c['id'] === $view_id) {
                    $coeff = (float)$c->coefficient;
                    foreach($c->participants->participant as $p) {
                        $membreId = (string)$p['membreRef'];
                        $membreName = "";
                        foreach($xml->membres->membre as $m) {
                            if((string)$m['id'] === $membreId) {
                                $membreName = $m->nom . " " . $m->prenom;
                            }
                        }
                        
                        // Example score calculation - adjust formula as required by your assignment
                        $complexite = (float)$p->complexite;
                        $temps = (float)$p->tempsExecution;
                        $score = ($complexite * 5) - ($temps * 0.1); 

                        $results[] = [
                            'name' => $membreName,
                            'complexite' => $complexite,
                            'temps' => $temps,
                            'score' => $score
                        ];
                    }
                }
            }
            
            usort($results, 'compare_scores_desc');
            
            if(count($results) > 0) {
                echo "<table><tr><th>Rang</th><th>Participant</th><th>Complexité</th><th>Temps (ms)</th><th>Score</th></tr>";
                $rang = 1;
                foreach($results as $res) {
                    $crown = ($rang == 1) ? ' 👑' : '';
                    echo "<tr>
                            <td>{$rang}{$crown}</td>
                            <td>{$res['name']}</td>
                            <td>{$res['complexite']}</td>
                            <td>{$res['temps']}</td>
                            <td><strong>" . number_format($res['score'], 2) . "</strong></td>
                          </tr>";
                    $rang++;
                }
                echo "</table>";
            } else {
                echo "<p>Aucun participant pour ce concours.</p>";
            }
        }
        ?>
    </section>

    <section>
        <h2>✍️ Nouvelle Inscription</h2>
        <form method="POST" action="index.php">
            <input type="hidden" name="action" value="inscription">
            
            <label>Concours:</label>
            <select name="concours" required>
                <option value="">Sélectionnez...</option>
                <?php foreach ($xml->concours->concours as $c): ?>
                    <option value="<?= $c['id'] ?>"><?= $c->titre ?></option>
                <?php endforeach; ?>
            </select>

            <label>Membre:</label>
            <select name="membre" required>
                <option value="">Sélectionnez...</option>
                <?php foreach ($xml->membres->membre as $m): ?>
                    <option value="<?= $m['id'] ?>"><?= $m->nom ?> <?= $m->prenom ?></option>
                <?php endforeach; ?>
            </select>

            <div class="form-row">
                <div>
                    <label>Complexité de l'algo (0-100):</label>
                    <input type="number" name="complexite" min="0" max="100" required>
                </div>
                <div>
                    <label>Temps exécution (ms):</label>
                    <input type="number" name="temps" min="1" required>
                </div>
            </div>

            <button type="submit" class="btn-primary block">S'inscrire</button>
        </form>
    </section>
</main>

</body>
</html>