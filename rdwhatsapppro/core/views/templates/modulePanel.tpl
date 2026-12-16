{* Raditoweb module panel *}
<div class="rd-panel">
    <div class="rd-panel__grid">
        <div class="rd-panel__sidebar">
            <div class="rd-sidebar rd-sidebar--tabs">
                <div class="rd-sidebar__nav" role="navigation" aria-label="{l s='منوی ماژول' mod='rdwhatsapppro'}">
                    {assign var='rdGroup' value=''}
                    {foreach $TabsModule as $key => $tabs}
                        {if isset($tabs.group) && $tabs.group && $tabs.group != $rdGroup}
                            <div class="rd-sidebar__group">{$tabs.group|escape:'html':'UTF-8'}</div>
                            {assign var='rdGroup' value=$tabs.group}
                        {/if}
                        <a href="{$tabs.link|escape:'html':'UTF-8'}"
                           class="rd-nav-item rd-accent--{if isset($tabs.color) && $tabs.color}{$tabs.color|escape:'html':'UTF-8'}{else}brand{/if}{if $tabs.controller == $ActiveTab} rd-nav-item--active{/if}"
                           {if $tabs.controller == $ActiveTab}aria-current="page"{/if}>
                            <span class="rd-nav-item__icon">
                                {if isset($tabs.img) && $tabs.img}<img src="{$tabs.img|escape:'html':'UTF-8'}" alt="">
                                {elseif isset($tabs.icon) && $tabs.icon}<i class="{$tabs.icon|escape:'html':'UTF-8'}"></i>{/if}
                            </span>
                            <span class="rd-nav-item__label">{$tabs.title|escape:'html':'UTF-8'}{if isset($tabs.extra)}{$tabs.extra nofilter}{/if}</span>
                        </a>
                    {/foreach}
                </div>
            </div>
            {if isset($DetailTabsModule) && $DetailTabsModule}
                <div class="rd-sidebar rd-sidebar--meta">
                    <div class="rd-sidebar__title">{l s='نسخه و پشتیبانی' mod='rdwhatsapppro'}</div>
                    <div class="rd-sidebar__meta">
                        {foreach $DetailTabsModule as $tabs}
                            {if $tabs.link != '#'}<a href="{$tabs.link|escape:'html':'UTF-8'}" class="rd-meta-item {$tabs.Class|escape:'html':'UTF-8'}" target="_blank" rel="noopener">{else}<span class="rd-meta-item {$tabs.Class|escape:'html':'UTF-8'}">{/if}
                                {if isset($tabs.icon) && $tabs.icon}<i class="{$tabs.icon|escape:'html':'UTF-8'}"></i>{/if}
                                <span>{$tabs.title|escape:'html':'UTF-8'}</span>
                            {if $tabs.link != '#'}</a>{else}</span>{/if}
                        {/foreach}
                    </div>
                </div>
            {/if}
        </div>
        <div class="rd-panel__main">
            {if isset($HeaderModule)}{$HeaderModule nofilter}{/if}
            {if isset($ModuleActive) && $ModuleActive === false && (!isset($ActiveTabKey) || $ActiveTabKey != 'Panel')}
                <div class="rd-alert rd-alert--warning" role="status">
                    <span class="rd-alert__icon"><i class="icon-power-off"></i></span>
                    <span class="rd-alert__text">
                        <span class="rd-strong">{l s='ماژول خاموش است.' mod='rdwhatsapppro'}</span>
                        {l s='تغییرات ذخیره می‌شوند، ولی تا ماژول روشن نشود در فروشگاه اثری ندارند.' mod='rdwhatsapppro'}
                    </span>
                    {if isset($SettingLink) && $SettingLink && (!isset($ActiveTabKey) || $ActiveTabKey != 'Setting')}
                        <a class="rd-btn rd-btn--sm" href="{$SettingLink|escape:'html':'UTF-8'}">{l s='روشن کردن در تنظیمات' mod='rdwhatsapppro'}</a>
                    {/if}
                </div>
            {/if}
            {if isset($LicenseNotice) && $LicenseNotice}{$LicenseNotice nofilter}{/if}
            {if isset($ValueTabPlain) && $ValueTabPlain}
                {$ValueTab nofilter}
            {elseif !is_array($ValueTab)}
                <div class="rd-card"><div class="rd-card__body">{$ValueTab nofilter}</div></div>
            {else}
                {assign var='innerTab' value=''}
                {if isset($ActiveInnerTab) && $ActiveInnerTab}{assign var='innerTab' value=$ActiveInnerTab}{/if}
                {if !$innerTab && isset($smarty.get.rd_tab)}{assign var='innerTab' value=$smarty.get.rd_tab}{/if}
                <div class="rd-card rd-card--tabs">
                    <ul class="rd-tabs nav nav-tabs" role="tablist">
                        {foreach from=$ValueTab item='tab' name='ValueTab'}
                            {assign var='isActive' value=false}
                            {if $innerTab}{if $innerTab == $tab.target}{assign var='isActive' value=true}{/if}
                            {elseif $smarty.foreach.ValueTab.first}{assign var='isActive' value=true}{/if}
                            <li class="{if $isActive}active{/if}"><a href="#RDW_{$tab.target|escape:'html':'UTF-8'}" data-toggle="tab" role="tab">{$tab.title|escape:'html':'UTF-8'}</a></li>
                        {/foreach}
                    </ul>
                    <div class="tab-content rd-tabs__content">
                        {foreach from=$ValueTab item='tab' name='ValueTab'}
                            {assign var='isActive' value=false}
                            {if $innerTab}{if $innerTab == $tab.target}{assign var='isActive' value=true}{/if}
                            {elseif $smarty.foreach.ValueTab.first}{assign var='isActive' value=true}{/if}
                            <div id="RDW_{$tab.target|escape:'html':'UTF-8'}" class="tab-pane{if $isActive} active{/if}" role="tabpanel">{$tab.value nofilter}</div>
                        {/foreach}
                    </div>
                </div>
            {/if}
            {if isset($FooterModule)}{$FooterModule nofilter}{/if}
        </div>
    </div>
</div>
