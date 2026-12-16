{*
 * Radi WhatsApp – floating chat box
 *
 * @author    Raditoweb.com
 * @license   https://opensource.org/licenses/AFL-3.0 Academic Free License (AFL 3.0)
 *}
<div class="rdwp rdwp--{$rdwp_side|escape:'html':'UTF-8'}" id="rdwp" dir="rtl">
    <div class="rdwp-panel" id="rdwp-panel" role="dialog" aria-labelledby="rdwp-title" hidden>
        <div class="rdwp-head">
            <span class="rdwp-head-logo"><img src="{$rdwp_img_dir|escape:'html':'UTF-8'}WhatsappLogo.svg" alt="" width="22" height="22"></span>
            <div class="rdwp-head-text">
                <div class="rdwp-title" id="rdwp-title">{$rdwp_title|escape:'html':'UTF-8'}</div>
                {if $rdwp_subtitle}<div class="rdwp-subtitle">{$rdwp_subtitle|escape:'html':'UTF-8'}</div>{/if}
            </div>
            <button type="button" class="rdwp-close" data-rdwp-toggle aria-label="{l s='بستن' mod='rdwhatsapppro'}"><svg viewBox="0 0 24 24" width="14" height="14" aria-hidden="true"><path d="M5 5l14 14M19 5L5 19" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" fill="none"/></svg></button>
        </div>
        <div class="rdwp-agents">
            {foreach from=$rdwp_agents item=agent}
                <button type="button" class="rdwp-agent{if $agent.selected} is-active{/if}{if !$agent.online} is-offline{/if}"
                        data-phone="{$agent.agent_phone|escape:'html':'UTF-8'}"
                        aria-pressed="{if $agent.selected}true{else}false{/if}">
                    <span class="rdwp-agent-avatar">
                        <img class="rdwp-agent-img" src="{$agent.image_url|escape:'html':'UTF-8'}" alt="" width="44" height="44" loading="lazy">
                        {if $agent.has_hours}<span class="rdwp-agent-dot" aria-hidden="true"></span>{/if}
                    </span>
                    <span class="rdwp-agent-text">
                        <span class="rdwp-agent-name">{$agent.agent_name|escape:'html':'UTF-8'}</span>
                        {if $agent.agent_department}<span class="rdwp-agent-role">{$agent.agent_department|escape:'html':'UTF-8'}</span>{/if}
                        {if !$agent.online}
                            <span class="rdwp-agent-status">{l s='آفلاین' mod='rdwhatsapppro'}{if $agent.offline_text} · {$agent.offline_text|escape:'html':'UTF-8'}{/if}</span>
                        {elseif $agent.has_hours}
                            <span class="rdwp-agent-status is-online">{l s='آنلاین' mod='rdwhatsapppro'}</span>
                        {/if}
                    </span>
                    <span class="rdwp-agent-check" aria-hidden="true"></span>
                </button>
            {/foreach}
        </div>
        <form class="rdwp-compose" id="rdwp-form" action="#" novalidate>
            <input class="rdwp-input" id="rdwp-msg" type="text" autocomplete="off"
                   placeholder="{l s='یک پیام بنویسید...' mod='rdwhatsapppro'}"
                   aria-label="{l s='متن پیام' mod='rdwhatsapppro'}">
            <button type="submit" class="rdwp-send" aria-label="{l s='ارسال در واتساپ' mod='rdwhatsapppro'}">
                <img src="{$rdwp_img_dir|escape:'html':'UTF-8'}SendMessage.svg" alt="" width="16" height="16">
            </button>
        </form>
    </div>
    {if $rdwp_greeting}
        <div class="rdwp-greet" id="rdwp-greet" role="status" hidden>
            <button type="button" class="rdwp-greet-text" data-rdwp-toggle>{$rdwp_greeting|escape:'html':'UTF-8'}</button>
            <button type="button" class="rdwp-greet-close" aria-label="{l s='بستن' mod='rdwhatsapppro'}"><svg viewBox="0 0 24 24" width="10" height="10" aria-hidden="true"><path d="M5 5l14 14M19 5L5 19" stroke="currentColor" stroke-width="3" stroke-linecap="round" fill="none"/></svg></button>
        </div>
    {/if}
    <button type="button" class="rdwp-fab" data-rdwp-toggle aria-expanded="false" aria-controls="rdwp-panel"
            aria-label="{l s='گفت‌وگو در واتساپ' mod='rdwhatsapppro'}">
        <img class="rdwp-fab-open" src="{$rdwp_img_dir|escape:'html':'UTF-8'}WhatsappLogo.svg" alt="" width="34" height="34">
        <img class="rdwp-fab-close" src="{$rdwp_img_dir|escape:'html':'UTF-8'}Close.svg" alt="" width="20" height="20">
    </button>
</div>
