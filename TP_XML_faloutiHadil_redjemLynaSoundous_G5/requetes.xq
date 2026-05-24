declare variable $categorie := "Intelligence Artificielle";
(: Q1 : Parcourir chaque membre, lier sa categorie par jointure ID/IDREF, et retourner ses informations complètes :)
<membres>
{
  for $m in doc("club.xml")//membre
  let $cat := doc("club.xml")//categorie[@id = $m/@categorieRef]
  return
    <membre id="{$m/@id}">
      <nomComplet>{concat($m/prenom, ' ', $m/nom)}</nomComplet>
      <email>{data($m/email)}</email>
      <categorie>{data($cat/@libelle)}</categorie>
    </membre>
}
</membres>;

(: Q2 : Sélectionner tous les concours, récupérer le libellé de leur catégorie, et les trier par date croissante :)
<concours_liste>
{
  for $c in doc("club.xml")//concours
  let $cat := doc("club.xml")//categorie[@id = $c/@categorieRef]
  order by xs:date($c/@date) ascending
  return
    <concours id="{$c/@id}" date="{$c/@date}" coefficient="{$c/@coefficient}">
      <titre>{data($c/titre)}</titre>
      <categorie>{data($cat/@libelle)}</categorie>
    </concours>
}
</concours_liste>;

(: Q3 : Parcourir les participants de chaque concours, calculer leur score selon la formule, et l'arrondir à 2 décimales :)
<scores_calcul>
{
  for $c in doc("club.xml")//concours
  return
    <concours titre="{$c/titre}">
    {
      for $p in $c//participant
      let $m := doc("club.xml")//membre[@id = $p/@membreRef]
      let $score := (xs:integer($p/complexite) + xs:integer($p/tempsExecution)) * xs:decimal($c/@coefficient)
      return
        <participant>
          <nomMembre>{concat($m/prenom, ' ', $m/nom)}</nomMembre>
          <complexite>{data($p/complexite)}</complexite>
          <tempsExecution>{data($p/tempsExecution)}</tempsExecution>
          <score>{round($score, 2)}</score>
        </participant>
    }
    </concours>
}
</scores_calcul>;

(: Q4 : Calculer les scores de chaque concours, trouver le score maximal via max(), et filtrer pour afficher le ou les vainqueurs :)
<vainqueurs_concours>
{
  for $c in doc("club.xml")//concours
  let $participants_scores := (
    for $p in $c//participant
    let $score := (xs:integer($p/complexite) + xs:integer($p/tempsExecution)) * xs:decimal($c/@coefficient)
    return <p id="{$p/@membreRef}" score="{$score}"/>
  )
  let $max_score := max($participants_scores/@score)
  return
    <concours id="{$c/@id}" titre="{$c/titre}">
    {
      for $v in $participants_scores[@score = $max_score]
      let $m := doc("club.xml")//membre[@id = $v/@id]
      return
        <vainqueur>
          <nom>{data($m/nom)}</nom>
          <prenom>{data($m/prenom)}</prenom>
          <score>{data($v/@score)}</score>
        </vainqueur>
    }
    </concours>
}
</vainqueurs_concours>;

(: Q5 : Filtrer les membres appartenant à l'ID de la catégorie "Intelligence Artificielle" et les trier par nom puis prénom :)
<membres_filtres categorie="{$categorie}">
{
  let $catId := doc("club.xml")//categorie[@libelle = $categorie]/@id
  for $m in doc("club.xml")//membre[@categorieRef = $catId]
  order by $m/nom ascending, $m/prenom ascending
  return
    <membre id="{$m/@id}">
      <nom>{data($m/nom)}</nom>
      <prenom>{data($m/prenom)}</prenom>
    </membre>
}
</membres_filtres>;