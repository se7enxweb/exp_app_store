{* Information: how this App Store is set up: version, mode, nodes, tools, install settings.
   $data: version, mode, runner, nodes, tools, cluster_kernel, methods, default_method, local_changes, deploy, can_install. *}
<header class="a4-pagehead a4-appstore-head">
    <div class="a4-pagehead-main">
        <h1 class="a4-pagehead-title">{'Information'|i18n( 'extension/exp_app_store' )}</h1>
        <p class="a4-pagehead-sub">{'How the App Store of this site is set up.'|i18n( 'extension/exp_app_store' )}</p>
    </div>
</header>
{if $data.blocked}<div class="a4-notice is-warn" role="status">{$data.blocked|wash}</div>{/if}
<ul class="a4-cards a4-appstore-cards">
    <li class="a4-card"><div class="a4-card-head"><h2 class="a4-card-title">{'App Store'|i18n( 'extension/exp_app_store' )}</h2></div>
        <div class="a4-card-body"><dl class="a4-facts is-rows">
            <div><dt>{'Version'|i18n( 'extension/exp_app_store' )}</dt><dd>exp_app_store {$data.version|wash}</dd></div>
            <div><dt>{'Mode'|i18n( 'extension/exp_app_store' )}</dt><dd>{$data.mode|wash}</dd></div>
            <div><dt>{'Runs go'|i18n( 'extension/exp_app_store' )}</dt><dd>{switch match=$data.runner}{case match='expqueue'}{'to the job queue (expqueue)'|i18n( 'extension/exp_app_store' )}{/case}{case match='blocked'}<span class="a4-badge is-warn">{'nowhere yet'|i18n( 'extension/exp_app_store' )}</span>{/case}{case}{'within the request'|i18n( 'extension/exp_app_store' )}{/case}{/switch}</dd></div>
            <div><dt>{'You may install'|i18n( 'extension/exp_app_store' )}</dt><dd>{if $data.can_install}{'yes (appstore/install)'|i18n( 'extension/exp_app_store' )}{else}{'no: appstore/install is needed'|i18n( 'extension/exp_app_store' )}{/if}</dd></div>
        </dl></div></li>
    <li class="a4-card"><div class="a4-card-head"><h2 class="a4-card-title">{'Install settings'|i18n( 'extension/exp_app_store' )}</h2></div>
        <div class="a4-card-body"><dl class="a4-facts is-rows">
            <div><dt>{'Methods'|i18n( 'extension/exp_app_store' )}</dt><dd>{$data.methods|implode( ', ' )|wash} ({'default'|i18n( 'extension/exp_app_store' )}: {$data.default_method|wash})</dd></div>
            <div><dt>{'Local changes'|i18n( 'extension/exp_app_store' )}</dt><dd>{$data.local_changes|wash}</dd></div>
            <div><dt>{'Deploy after each node'|i18n( 'extension/exp_app_store' )}</dt><dd>{$data.deploy|wash}</dd></div>
        </dl></div></li>
    <li class="a4-card"><div class="a4-card-head"><h2 class="a4-card-title">{'Tools'|i18n( 'extension/exp_app_store' )}</h2></div>
        <div class="a4-card-body"><dl class="a4-facts is-rows">
            {foreach $data.tools as $as_name => $as_tool}
            <div><dt>{include uri='design:appstore/parts/app_link.tpl' package=concat( 'se7enxweb/', $as_name ) title=$as_name}</dt><dd>{if $as_tool.present}{$as_tool.version|wash} {if $as_tool.active}<span class="a4-badge is-ok">{'active'|i18n( 'extension/exp_app_store' )}</span>{else}<span class="a4-badge">{'off'|i18n( 'extension/exp_app_store' )}</span>{/if} {if $as_tool.ready}<span class="a4-badge is-ok">{'ready'|i18n( 'extension/exp_app_store' )}</span>{else}<span class="a4-badge is-warn">{'too old'|i18n( 'extension/exp_app_store' )}</span>{/if}{else}<span class="a4-badge is-warn">{'missing'|i18n( 'extension/exp_app_store' )}</span>{/if}</dd></div>
            {/foreach}
            <div><dt>{'Cluster hosts (kernel)'|i18n( 'extension/exp_app_store' )}</dt><dd>{if $data.cluster_kernel}{'yes'|i18n( 'extension/exp_app_store' )}{else}{'no: this node only'|i18n( 'extension/exp_app_store' )}{/if}</dd></div>
        </dl></div></li>
</ul>
<section class="a4-appstore-section" aria-labelledby="info-nodes">
    <h2 class="a4-h2" id="info-nodes">{'Nodes'|i18n( 'extension/exp_app_store' )}</h2>
    <p class="a4-muted">{if $data.nodes.cluster}{'From settings/cluster.ini [ClusterSettings] HostList[]: an install runs on each, one after the other.'|i18n( 'extension/exp_app_store' )}{else}{'No settings/cluster.ini hosts: installs run on this installation only.'|i18n( 'extension/exp_app_store' )}{/if}</p>
    <div class="a4-table-wrap"><table class="a4-table a4-appstore-table">
        <thead><tr>{include uri='design:appstore/parts/th.tpl' key='node' label='Node'|i18n( 'extension/exp_app_store' ) sort=$sort}{include uri='design:appstore/parts/th.tpl' key='ssh' label='ssh' sort=$sort}{include uri='design:appstore/parts/th.tpl' key='root' label='Root'|i18n( 'extension/exp_app_store' ) sort=$sort}{include uri='design:appstore/parts/th.tpl' key='engine' label='Engine'|i18n( 'extension/exp_app_store' ) sort=$sort}{include uri='design:appstore/parts/th.tpl' key='user' label='User'|i18n( 'extension/exp_app_store' ) sort=$sort}</tr></thead>
        <tbody>{foreach $data.hosts as $as_host}<tr><td>{$as_host.name|wash}</td><td>{$as_host.ssh|wash}</td><td><code class="a4-appstore-mono">{$as_host.root|wash}</code></td><td>{$as_host.engine|wash}</td><td>{$as_host.user|wash}</td></tr>{/foreach}</tbody>
    </table></div>
    {foreach $data.nodes.errors as $as_error}<div class="a4-notice is-bad">{$as_error|wash}</div>{/foreach}
</section>
