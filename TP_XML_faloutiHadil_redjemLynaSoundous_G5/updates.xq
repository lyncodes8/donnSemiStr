(: 1. Insertion : Ajouter un nouveau membre complet dans la catégorie C2 sans conflit d'ID :)
insert node 
  <membre id="M009" categorieRef="C2">
    <nom>Zerrouk</nom>
    <prenom>Marwa</prenom>
    <email>M.zerrouk@club.dz</email>
  </membre>
into doc("club.xml")//membres;

(: 2. Modification : Modifier le coefficient du concours CO2 pour le passer à 2.0 :)
replace value of node doc("club.xml")//concours[@id="CO2"]/@coefficient with "2.0";

(: 3. Suppression : Supprimer un participant précis (M003) d'un concours donné (CO1) :)
delete node doc("club.xml")//concours[@id="CO1"]//participant[@membreRef="M003"];