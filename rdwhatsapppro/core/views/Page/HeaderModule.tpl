{* Raditoweb page header *}
<div class="rd-header">
    <span class="rd-header__icon">
        {if $HeaderImg}<img src="{$HeaderImg|escape:'html':'UTF-8'}" alt="">{elseif $HeaderIcon}<i class="{$HeaderIcon|escape:'html':'UTF-8'}"></i>{/if}
    </span>
    <div class="rd-header__text">
        {if !$HeaderIsPanel}
            <div class="rd-header__crumb">
                {if $HeaderPanelLink}<a href="{$HeaderPanelLink|escape:'html':'UTF-8'}">{$HeaderModuleName|escape:'html':'UTF-8'}</a>{else}{$HeaderModuleName|escape:'html':'UTF-8'}{/if}
            </div>
        {/if}
        <div class="rd-header__title" role="heading" aria-level="1">{$HeaderTitle|escape:'html':'UTF-8'}</div>
        {if $HeaderText}<div class="rd-header__sub">{$HeaderText|escape:'html':'UTF-8'}</div>{/if}
    </div>
    <span class="rd-header__version" dir="ltr">v{$HeaderVersion|escape:'html':'UTF-8'}</span>
</div>
