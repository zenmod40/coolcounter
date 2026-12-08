{* CoolCounter : en-tête ZM40, onglets Réglages / Modules ZM40 (un seul formulaire). *}
<div class="zm40-ah">
  <div class="zm40-ah-brand">
    <div>
      <h2>CoolCounter</h2>
      <div class="zm40-ah-sub">Produits vendus uniquement en boutique &middot; v{$ccn.version|escape:'html':'UTF-8'}</div>
    </div>
  </div>
  <span class="zm40-ah-badge">{if $ccn.count > 1}{$ccn.count|intval} fiches en boutique seulement{else}{$ccn.count|intval} fiche en boutique seulement{/if}</span>
</div>

{include file=$ccn.partials|cat:'zm40_update.tpl'}
{if $ccn.notice}<div class="alert alert-success">{$ccn.notice|escape:'html':'UTF-8'}</div>{/if}
{if $ccn.catalog}<div class="alert alert-warning">Le mode catalogue est activé : aucun produit ne se vend en ligne, le message n'est donc pas affiché.</div>{/if}

<ul class="zm40-tabs" id="zm40-tabs">
  <li data-tab="reglages"><i class="icon icon-cogs"></i>Réglages</li>
  <li data-tab="ecosystem"><i class="icon icon-th-large"></i>Modules ZM40</li>
</ul>

<form method="post" action="{$ccn.action|escape:'html':'UTF-8'}" class="form-horizontal">
  <div class="zm40-tab-content" data-content="reglages">
    <div class="panel">
      <h3><i class="icon-info-circle"></i> Fonctionnement</h3>
      <p>Pour vendre un produit uniquement en boutique, ouvrez sa fiche, onglet <b>Options</b>, et décochez <b>Disponible à la vente</b>. C'est tout. Le module se charge du reste :</p>
      <ul class="ccn-list">
        <li>le message ci-dessous remplace la quantité et le bouton « Ajouter au panier » ;</li>
        <li>la rupture passe en « commandes autorisées » : ni bloc « Prévenez-moi », ni vignette barrée dans les groupes de fiches ;</li>
        <li>Google lit « disponible en magasin uniquement » ;</li>
        <li>le panier refuse le produit, même par un lien direct.</li>
      </ul>
      <p class="help-block">Recochez la case pour remettre le produit en vente en ligne : la rupture revient au réglage général de la boutique.</p>
    </div>

    <div class="panel">
      <h3><i class="icon-comment"></i> Message affiché sur la fiche</h3>
      {foreach from=$ccn.messages item=m}
        <div class="form-group">
          <label class="control-label col-lg-3">{$m.name|escape:'html':'UTF-8'}
            {if $m@first}<span class="help-block ccn-help">Laissé vide dans une langue, la fiche garde le bouton grisé.</span>{/if}
          </label>
          <div class="col-lg-6"><input type="text" name="message_{$m.id|intval}" value="{$m.value|escape:'html':'UTF-8'}" maxlength="255"></div>
        </div>
      {/foreach}
    </div>

    <div class="panel">
      <h3><i class="icon-refresh"></i> Vérifier toutes les fiches</h3>
      <p>Passe en « commandes autorisées » toutes les fiches non disponibles à la vente. Utile après un import fait hors du back-office ou une modification directe en base.</p>
      <button type="submit" name="syncCoolCounter" value="1" class="btn btn-default"><i class="icon-refresh"></i> Vérifier maintenant</button>
    </div>
  </div>

  <div class="zm40-tab-content" data-content="ecosystem">
    {include file=$ccn.partials|cat:'zm40_modules.tpl'}
    {if !isset($zm40_modules) || !$zm40_modules|@count}<div class="panel"><p style="margin:0">Aucun module à afficher pour le moment.</p></div>{/if}
    <div class="panel">
      <div class="form-group">
        <label class="control-label col-lg-3">Mises à jour</label>
        <div class="col-lg-9"><div class="checkbox"><label><input type="checkbox" name="zm40_net" value="1"{if $zm40_net_enabled} checked{/if}>
          Vérifier les mises à jour et actualiser la liste des modules ZM40</label></div>
          <p class="help-block">Une fois par jour au plus, une requête anonyme vers zm40.com met la liste à jour et GitHub donne la dernière version. Désactivé, la liste reste affichée telle quelle. Aucune donnée de la boutique n'est transmise.</p></div>
      </div>
    </div>
  </div>

  <div class="panel-footer clearfix">
    <button type="submit" name="submitCoolCounter" value="1" class="btn btn-default pull-right"><i class="process-icon-save"></i> Enregistrer</button>
  </div>
</form>

{include file=$ccn.partials|cat:'zm40_panel.tpl'}
{include file=$ccn.partials|cat:'zm40_footer.tpl'}

<script>
(function () {
  var tabs = document.querySelectorAll('#zm40-tabs li');
  var contents = document.querySelectorAll('.zm40-tab-content');
  function ouvrir(cible) {
    var li = document.querySelector('#zm40-tabs li[data-tab="' + cible + '"]');
    var pane = document.querySelector('.zm40-tab-content[data-content="' + cible + '"]');
    if (!li || !pane) { return false; }
    tabs.forEach(function (x) { x.classList.remove('is-active'); });
    contents.forEach(function (x) { x.classList.remove('is-active'); });
    li.classList.add('is-active');
    pane.classList.add('is-active');
    try { sessionStorage.setItem('zm40_coolcounter_tab', cible); } catch (e) {}
    return true;
  }
  tabs.forEach(function (li) { li.addEventListener('click', function () { ouvrir(li.getAttribute('data-tab')); }); });
  var saved = '';
  try { saved = sessionStorage.getItem('zm40_coolcounter_tab') || ''; } catch (e) {}
  ouvrir(saved) || ouvrir('reglages');
})();
</script>
