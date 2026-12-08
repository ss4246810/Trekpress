<?php
/** Email-safe shared layout using the active site's saved branding. */
if (!defined('ABSPATH')) { exit; }

if (!function_exists('trekking_render_email_template')) {
    function trekking_render_email_template($data)
    {
        $brand = sanitize_hex_color(get_theme_mod('trekpress_brand_color', '')) ?: '#14532d';
        $brand = sanitize_hex_color(apply_filters('trekking_email_brand_color', $brand)) ?: '#14532d';
        $site = get_bloginfo('name');
        $logo = wp_get_attachment_image_url((int) get_theme_mod('custom_logo'), 'medium');
        ob_start();
        ?>
        <!doctype html>
        <html lang="<?php echo esc_attr(get_bloginfo('language')); ?>">
        <head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"></head>
        <body style="margin:0;background:#f3f4f6;color:#111827;font-family:Arial,Helvetica,sans-serif;">
        <div style="display:none;max-height:0;overflow:hidden;"><?php echo esc_html($data['preheader'] ?? ''); ?></div>
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td align="center" style="padding:24px 12px;">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff;border:1px solid #e5e7eb;">
        <tr><td style="padding:24px;border-top:6px solid <?php echo esc_attr($brand); ?>;">
        <?php if ($logo) : ?><img src="<?php echo esc_url($logo); ?>" alt="<?php echo esc_attr($site); ?>" width="160" style="max-width:160px;height:auto;display:block;margin-bottom:16px;"><?php endif; ?>
        <p style="font-size:18px;font-weight:bold;"><?php echo esc_html($site); ?></p>
        <p><?php echo esc_html($data['eyebrow'] ?? ''); ?></p>
        <h1 style="font-size:26px;line-height:1.3;"><?php echo esc_html($data['title'] ?? ''); ?></h1>
        <p style="line-height:1.6;"><?php echo esc_html($data['intro'] ?? ''); ?></p>
        <table width="100%" cellpadding="8" cellspacing="0" style="border-collapse:collapse;">
        <?php foreach (($data['details'] ?? array()) as $label => $value) : ?>
        <tr><th scope="row" align="left" style="border-bottom:1px solid #e5e7eb;vertical-align:top;"><?php echo esc_html($label); ?></th><td style="border-bottom:1px solid #e5e7eb;word-break:break-word;"><?php echo esc_html((string) $value); ?></td></tr>
        <?php endforeach; ?>
        </table>
        <?php if (!empty($data['message'])) : ?>
        <h2 style="font-size:18px;"><?php echo esc_html($data['message_label'] ?? 'Message'); ?></h2>
        <p style="line-height:1.6;word-break:break-word;"><?php echo nl2br(esc_html($data['message'])); ?></p>
        <?php endif; ?>
        <?php if (!empty($data['button_url']) && !empty($data['button_label'])) : ?>
        <p style="margin:28px 0;"><a href="<?php echo esc_url($data['button_url']); ?>" style="display:inline-block;padding:14px 20px;border:2px solid <?php echo esc_attr($brand); ?>;color:#111827;text-decoration:underline;font-weight:bold;"><?php echo esc_html($data['button_label']); ?></a></p>
        <?php endif; ?>
        <p style="font-size:14px;line-height:1.6;"><?php echo esc_html($data['footer_note'] ?? ''); ?></p>
        <p style="font-size:14px;">This is a pending request. No payment has been taken and no seats are guaranteed.</p>
        </td></tr></table></td></tr></table>
        </body></html>
        <?php
        return ob_get_clean();
    }
}
