{**
 * m4p_advancedpopup
 *
 * @author    Modules4Presta <contact@modules4presta.io>
 * @copyright 2026 Nice Code sp. z o.o. (Modules4Presta)
 * @license   https://opensource.org/licenses/MIT MIT License
 *}

{* Each campaign waits in a <template>: its dialog, heading and images join the page only when it opens. *}
{foreach from=$m4p_popups item=popup}
  {$popupId = $popup.id|intval}
  <template data-m4p-popup data-popup-id="{$popupId}" data-delay="{$popup.delay|intval}" data-repeat="{$popup.repeat_days|intval}" data-start="{$popup.start|intval}" data-end="{$popup.end|intval}" data-opens="{$popup.opens_on|escape:'html':'UTF-8'}">
    <dialog class="m4p-popup m4p-popup--{$popup.layout|escape:'html':'UTF-8'} m4p-popup--{$popup.kind|escape:'html':'UTF-8'}{if $popup.picture} m4p-popup--has-media{/if}" tabindex="-1" {if $popup.title}aria-labelledby="m4p-popup-title-{$popupId}"{else}aria-label="{l s='Notice' d='Modules.M4padvancedpopup.Shop'}"{/if}>
      <button type="button" class="m4p-popup__close" data-m4p-popup-close title="{l s='Close' d='Modules.M4padvancedpopup.Shop'}" aria-label="{l s='Close' d='Modules.M4padvancedpopup.Shop'}">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
      </button>
      {if $popup.picture}
        <picture class="m4p-popup__media">
          {foreach from=$popup.picture.sources key=format item=url}
            <source type="image/{$format|escape:'html':'UTF-8'}" srcset="{$url|escape:'html':'UTF-8'}">
          {/foreach}
          <img src="{$popup.picture.src|escape:'html':'UTF-8'}" alt="" width="{$popup.picture.width|intval}" height="{$popup.picture.height|intval}" decoding="async">
        </picture>
      {/if}
      <div class="m4p-popup__body">
        {if $popup.tags}
          <ul class="m4p-popup__tags">
            {foreach from=$popup.tags item=tag}<li>{$tag|escape:'html':'UTF-8'}</li>{/foreach}
          </ul>
        {/if}
        {if $popup.title}
          <h2 class="m4p-popup__title" id="m4p-popup-title-{$popupId}">{$popup.title|escape:'html':'UTF-8'}</h2>
        {/if}
        {if $popup.content}
          <div class="m4p-popup__content">{$popup.content|replace:'<img ':'<img loading="lazy" decoding="async" ' nofilter}</div>
        {/if}
        {if $popup.kind == 'file'}
          <form class="m4p-popup__form" action="{$m4p_popup_request_url|escape:'html':'UTF-8'}" method="post" novalidate data-m4p-popup-form
            data-sending="{l s='Sending…' d='Modules.M4padvancedpopup.Shop'}"
            data-failed="{l s='The e-mail could not be sent. Try again later.' d='Modules.M4padvancedpopup.Shop'}">
            <input type="hidden" name="token" value="{$m4p_popup_token|escape:'html':'UTF-8'}">
            <input type="hidden" name="id_popup" value="{$popupId}">
            {* Honeypot: hidden from people, filled in by form bots. *}
            <div class="m4p-popup__trap" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
            {if $m4p_popup_customer_email}
              <p class="m4p-popup__account">{$m4p_popup_account_note|escape:'html':'UTF-8'}</p>
            {else}
              <div class="m4p-popup__field">
                <label for="m4p-popup-email-{$popupId}">{$m4p_popup_email_label|escape:'html':'UTF-8'}</label>
                <input class="form-control" type="email" name="email" id="m4p-popup-email-{$popupId}" autocomplete="email" inputmode="email" required aria-describedby="m4p-popup-status-{$popupId}" {if $m4p_popup_email_placeholder}placeholder="{$m4p_popup_email_placeholder|escape:'html':'UTF-8'}"{/if}>
              </div>
            {/if}
            <label class="m4p-popup__check">
              <input class="form-check-input" type="checkbox" name="consent_file" value="1" required>
              <span>{$popup.consent_label nofilter}</span>
            </label>
            {if $popup.newsletter_label}
              <label class="m4p-popup__check">
                <input class="form-check-input" type="checkbox" name="consent_newsletter" value="1">
                <span>{$popup.newsletter_label nofilter}</span>
              </label>
            {/if}
            {* Classes m4p-msg / m4p-msg--success / m4p-msg--danger come from the theme's message component when it has one. *}
            <div class="m4p-popup__status" id="m4p-popup-status-{$popupId}" role="status" aria-live="polite" data-m4p-popup-status hidden>
              <svg class="m4p-msg__icon m4p-popup__status-icon m4p-popup__status-icon--success" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/></svg>
              <svg class="m4p-msg__icon m4p-popup__status-icon m4p-popup__status-icon--danger" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="10"/><path d="M12 8v4"/><path d="M12 16h.01"/></svg>
              <p class="m4p-msg__body m4p-popup__status-text" data-m4p-popup-status-text></p>
            </div>
            <button type="submit" name="submitM4pPopupFile" value="1" class="btn btn-primary m4p-popup__submit">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/><path d="M10 9H8"/><path d="M16 13H8"/><path d="M16 17H8"/></svg>
              <span>{if $popup.submit_label}{$popup.submit_label|escape:'html':'UTF-8'}{else}{l s='Send me the file' d='Modules.M4padvancedpopup.Shop'}{/if}</span>
            </button>
            {if $popup.note}<p class="m4p-popup__note">{$popup.note nofilter}</p>{/if}
          </form>
        {elseif $popup.cta_label && $popup.cta_url}
          <a class="btn btn-primary m4p-popup__cta" href="{$popup.cta_url|escape:'html':'UTF-8'}">{$popup.cta_label|escape:'html':'UTF-8'}</a>
        {/if}
      </div>
    </dialog>
  </template>
{/foreach}
