document.addEventListener("DOMContentLoaded", function () {

    fetch("api/dashboard.php")
        .then(response => response.json())
        .then(data => {

            afficherProduits(data.produits);
            afficherCommandes(data.commandes);
            afficherActions(data.actions);
            calculerRevenus(data.actions);

        })
        .catch(error => console.error("Erreur :", error));
});


// =========================
// AFFICHER PRODUITS
// =========================
function afficherProduits(produits) {

    const table = document.getElementById("table-produits");
    table.innerHTML = "";

    produits.forEach(produit => {
        table.innerHTML += `
            <tr>
                <td>${produit.nom}</td>
                <td>${produit.description}</td>
                <td>${produit.quantite}</td>
            </tr>
        `;
    });
}


// =========================
// AFFICHER COMMANDES
// =========================
function afficherCommandes(commandes) {

    const table = document.getElementById("table-commandes");
    table.innerHTML = "";

    commandes.forEach(cmd => {
        table.innerHTML += `
            <tr>
                <td>${cmd.id}</td>
                <td>${cmd.produit}</td>
                <td>${cmd.quantite}</td>
                <td>${cmd.etat}</td>
            </tr>
        `;
    });
}


// =========================
// AFFICHER HISTORIQUE
// =========================
function afficherActions(actions) {

    const table = document.getElementById("table-actions");
    table.innerHTML = "";

    actions.forEach(act => {
        table.innerHTML += `
            <tr>
                <td>${act.action}</td>
                <td>${act.type}</td>
                <td>${act.montant} FCFA</td>
                <td>${act.date}</td>
            </tr>
        `;
    });
}


// =========================
// CALCULER REVENUS
// =========================
function calculerRevenus(actions) {

    let gains = 0;
    let pertes = 0;

    actions.forEach(act => {

        if (act.type === "gain") {
            gains += act.montant;
        } else {
            pertes += act.montant;
        }

    });

    const total = gains - pertes;

    document.getElementById("gains").textContent = gains;
    document.getElementById("pertes").textContent = pertes;
    document.getElementById("total").textContent = total;
}

