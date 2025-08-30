<?php
/**
 * Dynamic add-ons (ACF repeater) for Fluent Forms Payment (multi_payment_component)
 * Form: ID 4
 * Field name: workshop_add_ons
 *
 * ACF repeater: workshop_add_ons (rows: add_on_title, add_on_price)
 */

/* ---------- helpers ---------- */

if (!function_exists('cis_ff_num')) {
    function cis_ff_num($val) {
        if ($val === '' || $val === null) return null;
        return (float) str_replace([',', ' '], '', (string) $val);
    }
}

if (!function_exists('cis_ff_build_addon_options')) {
    /**
     * @return array [['label'=>'...', 'value'=>'10.00'], ...]
     */
    function cis_ff_build_addon_options($post_id) {
        if (!$post_id || !function_exists('get_field')) return [];
        $rows    = get_field('workshop_add_ons', $post_id);
        $options = [];

        if (is_array($rows)) {
            foreach ($rows as $row) {
                $label = isset($row['add_on_title']) ? trim((string) $row['add_on_title']) : '';
                $price = cis_ff_num($row['add_on_price'] ?? null);
                if ($label === '' || $price === null) continue;

                // value as string keeps comparisons stable in FF internals
                $options[] = [
                    'label' => wp_strip_all_tags($label),
                    'value' => number_format($price, 2, '.', '')
                ];
            }
        }
        return $options;
    }
}

/* ---------- 1) render-time options (for the frontend UI) ---------- */
add_filter('fluentform/rendering_field_data_multi_payment_component', function ($data, $form) {
    if ((int) ($form->id ?? 0) !== 4) return $data;

    $name = $data['attributes']['name'] ?? '';
    if ($name !== 'workshop_add_ons') return $data;

    // Prefer current post; if your form isn’t on the workshop post page,
    // you can also preload a hidden field via another filter and read it here.
    $post_id = get_queried_object_id();
    if (!$post_id) return $data;

    $options = cis_ff_build_addon_options($post_id);
    if ($options) {
        $data['settings']['pricing_options'] = array_values($options);
        // Optional: enforce checkbox vs radio
        // $data['settings']['display_type'] = 'checkbox';
    }
    return $data;
}, 10, 2);

/* ---------- 2) backend pricing options (for calculation/validation) ---------- */
/* This is the critical bit that prevents "This payment item is invalid" */
add_filter('fluentform/payment_field_multi_payment_component_pricing_options', function ($pricingOptions, $item, $form) {
    if ((int) ($form->id ?? 0) !== 4) return $pricingOptions;

    $name = $item['attributes']['name'] ?? '';
    if ($name !== 'workshop_add_ons') return $pricingOptions;

    $post_id = get_queried_object_id();
    if (!$post_id) return $pricingOptions;

    $dynamic = cis_ff_build_addon_options($post_id);
    return $dynamic ?: $pricingOptions;
}, 10, 3);