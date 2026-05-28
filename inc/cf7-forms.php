<?php
/**
 * CF7 form definitions — consumed by `tools/seed-content.php` (Stage 20)
 * to (re)create the 3 forms on a fresh install. Idempotent: the seed
 * checks for existing forms by `post_name` before inserting.
 *
 * Each definition is the arguments dict for `wp_insert_post()` plus the
 * CF7-specific meta keys (`_form`, `_mail`). Additional CF7 meta keys
 * (`_messages`, `_additional_settings`) fall back to the plugin's
 * defaults when omitted here.
 *
 * Form bodies use **nowdoc** (`<<<'HTML'`) rather than heredoc so the
 * `[shortcode]`-looking CF7 mail-tags and any literal `$` characters in
 * placeholder copy (e.g. price ranges) can never be interpreted as PHP
 * variable interpolation.
 *
 * Mail header safety: every `_mail['additional_headers']` sets
 * `Reply-To: [email]`. This relies on CF7 stripping CR/LF from mail-tag
 * substitutions before injection into headers — see `WPCF7_MailTaggedText`
 * in the contact-form-7 plugin. If a CF7 release ever changes that
 * contract, the Reply-To values become a header-injection vector.
 *
 * @package Estatein
 * @since   0.1.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Returns the 3 CF7 form definitions used by the seed command.
 *
 * Forms (post_name):
 *   - `inquiry-long`  — long inquiry on Properties archive + Contact page.
 *   - `inquiry-short` — short inquiry embedded on Property Detail.
 *   - `footer-email`  — email-capture input in the footer.
 *
 * Form bodies use the custom form-tags registered in `src/Forms.php`
 * (`estatein_taxonomy_select`, `estatein_number_select`,
 * `estatein_price_bucket`, `estatein_contact_method`) plus standard CF7
 * tags and the `[honeypot]` tag from contact-form-7-honeypot.
 *
 * @since 0.1.0
 *
 * @return array<int, array<string, mixed>>
 */
function estatein_cf7_form_definitions(): array {
    $admin_email = (string) get_option( 'admin_email' );

    return [
        // ──────────────────────────────────────────────────────────────────
        // 1. Long inquiry — Properties archive + Contact page.
        // ──────────────────────────────────────────────────────────────────
        [
            'post_title'  => 'Long Inquiry',
            'post_name'   => 'inquiry-long',
            'post_status' => 'publish',
            'post_type'   => 'wpcf7_contact_form',
            '_form'       => trim( <<<'HTML'
<div class="field-row field-row--cols-4">
  <label class="field"><span class="field__label">First Name *</span>[text* first-name id:f-first-name class:field__input placeholder "Enter First Name"]</label>
  <label class="field"><span class="field__label">Last Name *</span>[text* last-name id:f-last-name class:field__input placeholder "Enter Last Name"]</label>
  <label class="field"><span class="field__label">Email *</span>[email* email id:f-email class:field__input placeholder "Enter Email Address"]</label>
  <label class="field"><span class="field__label">Phone</span>[tel phone id:f-phone class:field__input placeholder "Enter Phone Number"]</label>
</div>

<div class="field-row field-row--cols-4">
  <label class="field"><span class="field__label">Preferred Location</span>[estatein_taxonomy_select preferred-location taxonomy:property_location include_blank:"Select Location"]</label>
  <label class="field"><span class="field__label">Property Type</span>[estatein_taxonomy_select property-type taxonomy:property_type include_blank:"Select Property Type"]</label>
  <label class="field"><span class="field__label">No. of Bathrooms</span>[estatein_number_select bathrooms min:1 max:6 include_blank:"Select No. of Bathrooms"]</label>
  <label class="field"><span class="field__label">No. of Bedrooms</span>[estatein_number_select bedrooms min:1 max:6 include_blank:"Select No. of Bedrooms"]</label>
</div>

<div class="field-row field-row--cols-2">
  <label class="field"><span class="field__label">Budget</span>[estatein_price_bucket budget include_blank:"Select Budget"]</label>
  <label class="field"><span class="field__label">Preferred Contact Method</span>[estatein_contact_method preferred-contact-method]</label>
</div>

<label class="field">
  <span class="field__label">Message</span>
  [textarea message id:f-message class:field__input rows:5 placeholder "Enter Your Message Here.."]
</label>

[honeypot website]

<div class="form-actions">
  [acceptance agree-policy] I agree with Terms of Use and Privacy Policy [/acceptance]
  [submit class:btn class:btn--primary "Send Your Message"]
</div>
HTML
            ),
            '_mail' => [
                'subject'            => 'Inquiry: [first-name] [last-name]',
                'sender'             => '[first-name] [last-name] <' . $admin_email . '>',
                'recipient'          => $admin_email,
                'body'               => "New inquiry from [first-name] [last-name]\n\nEmail: [email]\nPhone: [phone]\nLocation: [preferred-location]\nProperty type: [property-type]\nBedrooms: [bedrooms]\nBathrooms: [bathrooms]\nBudget: [budget]\nPreferred contact: [preferred-contact-method]\n\nMessage:\n[message]",
                'additional_headers' => 'Reply-To: [email]',
                'attachments'        => '',
                'use_html'           => 0,
                'exclude_blank'      => 0,
            ],
        ],

        // ──────────────────────────────────────────────────────────────────
        // 2. Short inquiry — Property Detail.
        // ──────────────────────────────────────────────────────────────────
        [
            'post_title'  => 'Short Inquiry',
            'post_name'   => 'inquiry-short',
            'post_status' => 'publish',
            'post_type'   => 'wpcf7_contact_form',
            '_form'       => trim( <<<'HTML'
<div class="field-row field-row--cols-2">
  <label class="field"><span class="field__label">First Name</span>[text* first-name class:field__input placeholder "Enter First Name"]</label>
  <label class="field"><span class="field__label">Last Name</span>[text* last-name class:field__input placeholder "Enter Last Name"]</label>
</div>

<div class="field-row field-row--cols-2">
  <label class="field"><span class="field__label">Email</span>[email* email class:field__input placeholder "Enter your Email"]</label>
  <label class="field"><span class="field__label">Phone</span>[tel phone class:field__input placeholder "Enter Phone Number"]</label>
</div>

<!-- selected-property-slot -->

[hidden property-id default:get]
[hidden property-title default:get]

<label class="field">
  <span class="field__label">Message</span>
  [textarea message class:field__input rows:5 placeholder "Enter your Message here.."]
</label>

[honeypot website]

<div class="form-actions">
  [acceptance agree-policy] I agree with Terms of Use and Privacy Policy [/acceptance]
  [submit class:btn class:btn--primary "Send Your Message"]
</div>
HTML
            ),
            '_mail' => [
                'subject'            => 'Inquiry about: [property-title]',
                'sender'             => '[first-name] [last-name] <' . $admin_email . '>',
                'recipient'          => $admin_email,
                'body'               => "Property inquiry\n\nProperty: [property-title] (ID [property-id])\n\nFrom: [first-name] [last-name]\nEmail: [email]\nPhone: [phone]\n\nMessage:\n[message]",
                'additional_headers' => 'Reply-To: [email]',
                'attachments'        => '',
                'use_html'           => 0,
                'exclude_blank'      => 0,
            ],
        ],

        // ──────────────────────────────────────────────────────────────────
        // 3. Footer email capture.
        // ──────────────────────────────────────────────────────────────────
        [
            'post_title'  => 'Footer Email Capture',
            'post_name'   => 'footer-email',
            'post_status' => 'publish',
            'post_type'   => 'wpcf7_contact_form',
            '_form'       => trim( <<<'HTML'
<div class="email-capture">
  [email* email class:field__input placeholder "Enter Your Email"]
  [honeypot website]
  [submit class:btn class:btn--icon-only "→"]
</div>
HTML
            ),
            '_mail' => [
                'subject'            => 'Footer email signup',
                'sender'             => 'Estatein <' . $admin_email . '>',
                'recipient'          => $admin_email,
                'body'               => "New email subscriber:\n[email]",
                'additional_headers' => 'Reply-To: [email]',
                'attachments'        => '',
                'use_html'           => 0,
                'exclude_blank'      => 0,
            ],
        ],
    ];
}
