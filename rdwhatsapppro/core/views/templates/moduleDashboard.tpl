{* Raditoweb Panel dashboard *}
<div class="rd-dash">
    <div class="rd-stats">
        {if isset($ModuleActive) && $ModuleActive !== null}
            <div class="rd-stat rd-accent--{if $ModuleActive}green{else}orange{/if}">
                <span class="rd-stat__icon"><i class="icon-power-off"></i></span>
                <span class="rd-stat__body">
                    <span class="rd-stat__label">{l s='وضعیت ماژول' mod='rdwhatsapppro'}</span>
                    <span class="rd-stat__value">{if $ModuleActive}{l s='روشن' mod='rdwhatsapppro'}{else}{l s='خاموش' mod='rdwhatsapppro'}{/if}</span>
                </span>
                {if !$ModuleActive && $SettingLink}<a class="rd-btn rd-btn--sm" href="{$SettingLink|escape:'html':'UTF-8'}">{l s='روشن کردن' mod='rdwhatsapppro'}</a>{/if}
            </div>
        {/if}
        {if isset($LicenseActive)}
            <div class="rd-stat rd-accent--{if $LicenseActive}green{else}red{/if}">
                <span class="rd-stat__icon"><i class="icon-key"></i></span>
                <span class="rd-stat__body">
                    <span class="rd-stat__label">{l s='لایسنس' mod='rdwhatsapppro'}</span>
                    <span class="rd-stat__value">{if $LicenseActive}{l s='فعال' mod='rdwhatsapppro'}{else}{l s='ثبت نشده' mod='rdwhatsapppro'}{/if}</span>
                </span>
            </div>
        {/if}
    </div>

    {if $DashCards}
        <div class="rd-section">
            <div class="rd-section__title" role="heading" aria-level="2">{l s='بخش‌های ماژول' mod='rdwhatsapppro'}</div>
            <div class="rd-features">
                {foreach $DashCards as $card}
                    <a class="rd-feature rd-accent--{$card.color|escape:'html':'UTF-8'}" href="{$card.link|escape:'html':'UTF-8'}">
                        <span class="rd-feature__icon">{if $card.img}<img src="{$card.img|escape:'html':'UTF-8'}" alt="">{else}<i class="{$card.icon|escape:'html':'UTF-8'}"></i>{/if}</span>
                        <span class="rd-feature__body">
                            <span class="rd-feature__title">{$card.title|escape:'html':'UTF-8'}</span>
                            {if $card.description}<span class="rd-feature__text">{$card.description|escape:'html':'UTF-8'}</span>{/if}
                        </span>
                        <span class="rd-feature__go" aria-hidden="true"><i class="icon-angle-left"></i></span>
                    </a>
                {/foreach}
            </div>
        </div>
    {/if}

    {if $DashDescription || $DashIntro}
        <div class="rd-card rd-section">
            <div class="rd-card__body">
                <div class="rd-section__title" role="heading" aria-level="2">{l s='درباره ماژول' mod='rdwhatsapppro'}</div>
                {if $DashDescription}<div class="rd-lead">{$DashDescription|escape:'html':'UTF-8'}</div>{/if}
                {if $DashIntro}{$DashIntro nofilter}{/if}
            </div>
        </div>
    {/if}

    {if $DashExtra}
        <div class="rd-card rd-section">
            <div class="rd-card__body">{$DashExtra nofilter}</div>
        </div>
    {/if}
</div>
