{* Raditoweb page footer *}
<div class="rd-footer">
    <span class="rd-footer__brand"><span class="rd-footer__name">Raditoweb</span> · {l s='توسعه ماژول‌های حرفه‌ای پرستاشاپ' mod='rdwhatsapppro'}</span>
    <div class="rd-footer__links">
        {if isset($link_module) && $link_module && $link_module != 'https://raditoweb.com/'}<a href="{$link_module|escape:'html':'UTF-8'}" target="_blank" rel="noopener">{l s='صفحه محصول' mod='rdwhatsapppro'}</a>{/if}
        <a href="https://raditoweb.com/support" target="_blank" rel="noopener">{l s='پشتیبانی' mod='rdwhatsapppro'}</a>
        <a href="https://raditoweb.com" target="_blank" rel="noopener">{l s='وب‌سایت' mod='rdwhatsapppro'}</a>
    </div>
</div>
