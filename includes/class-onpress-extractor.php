<?php
/**
 * OnPress Design Extractor
 * Converts raw Figma API JSON into structured design tokens
 */

defined('ABSPATH') || exit;

class OnPress_Extractor {

    /**
     * Extract complete design system from Figma file data
     */
    public static function extract($file_data) {
        $design_system = [
            'colors'     => [],
            'typography' => [],
            'effects'    => [],
            'spacing'    => [],
            'radii'      => [],
            'components' => [],
            'pages'      => [],
            'metadata'   => [
                'name'           => $file_data['name'] ?? 'Untitled',
                'lastModified'   => $file_data['lastModified'] ?? '',
                'version'        => $file_data['version'] ?? '',
                'componentCount' => 0,
                'pageCount'      => 0,
            ],
        ];

        $document = $file_data['document'] ?? null;
        if (!$document) return $design_system;

        // Extract from styles metadata
        if (isset($file_data['styles'])) {
            foreach ($file_data['styles'] as $id => $style) {
                // Styles are references — actual values come from the document tree
            }
        }

        // Walk the document tree
        $seen_colors   = [];
        $seen_fonts    = [];
        $seen_spacing  = [];
        $seen_radii    = [];
        $seen_effects  = [];

        $pages = $document['children'] ?? [];
        $design_system['metadata']['pageCount'] = count($pages);

        foreach ($pages as $page) {
            $page_data = [
                'name'   => $page['name'],
                'frames' => [],
            ];

            foreach ($page['children'] ?? [] as $frame) {
                $extracted = self::extract_node($frame, 0, 8);
                $page_data['frames'][] = $extracted;

                // Collect tokens from the tree
                self::collect_tokens($frame, $seen_colors, $seen_fonts, $seen_spacing, $seen_radii, $seen_effects);

                // Track components
                if (in_array($frame['type'] ?? '', ['COMPONENT', 'COMPONENT_SET'])) {
                    $design_system['components'][] = $extracted;
                }
            }

            $design_system['pages'][] = $page_data;
        }

        // Deduplicate and format tokens
        $design_system['colors'] = array_values($seen_colors);
        $design_system['typography'] = array_values($seen_fonts);
        $design_system['spacing'] = self::format_spacing($seen_spacing);
        $design_system['radii'] = self::format_radii($seen_radii);
        $design_system['effects'] = array_values($seen_effects);
        $design_system['metadata']['componentCount'] = count($design_system['components']);

        return $design_system;
    }

    /**
     * Extract a single node recursively
     */
    private static function extract_node($node, $depth = 0, $max_depth = 8) {
        $extracted = [
            'id'            => $node['id'] ?? '',
            'name'          => $node['name'] ?? '',
            'type'          => $node['type'] ?? '',
            'width'         => $node['absoluteBoundingBox']['width'] ?? ($node['size']['x'] ?? 0),
            'height'        => $node['absoluteBoundingBox']['height'] ?? ($node['size']['y'] ?? 0),
            'layout'        => self::extract_layout($node),
            'styles'        => self::extract_styles($node),
            'children'      => [],
            'text'          => ($node['type'] ?? '') === 'TEXT' ? ($node['characters'] ?? '') : null,
            'isComponent'   => in_array($node['type'] ?? '', ['COMPONENT', 'COMPONENT_SET']),
            'componentName' => ($node['type'] ?? '') === 'COMPONENT' ? ($node['name'] ?? '') : null,
        ];

        // Recurse children
        if (isset($node['children']) && $depth < $max_depth) {
            foreach ($node['children'] as $child) {
                if (($child['visible'] ?? true) !== false) {
                    $extracted['children'][] = self::extract_node($child, $depth + 1, $max_depth);
                }
            }
        }

        return $extracted;
    }

    /**
     * Extract auto-layout data
     */
    private static function extract_layout($node) {
        $mode = $node['layoutMode'] ?? 'NONE';
        if ($mode === 'NONE') return null;

        return [
            'mode'          => $mode,
            'paddingTop'    => $node['paddingTop'] ?? 0,
            'paddingRight'  => $node['paddingRight'] ?? 0,
            'paddingBottom' => $node['paddingBottom'] ?? 0,
            'paddingLeft'   => $node['paddingLeft'] ?? 0,
            'itemSpacing'   => $node['itemSpacing'] ?? 0,
            'primaryAlign'  => $node['primaryAxisAlignItems'] ?? 'MIN',
            'counterAlign'  => $node['counterAxisAlignItems'] ?? 'MIN',
            'wrap'          => $node['layoutWrap'] ?? 'NO_WRAP',
        ];
    }

    /**
     * Extract visual styles
     */
    private static function extract_styles($node) {
        $styles = [
            'fills'          => [],
            'strokes'        => [],
            'cornerRadius'   => 0,
            'opacity'        => $node['opacity'] ?? 1,
            'effects'        => [],
            'fontSize'       => null,
            'fontFamily'     => null,
            'fontWeight'     => null,
            'lineHeight'     => null,
            'letterSpacing'  => null,
            'textAlign'      => null,
            'color'          => null,
        ];

        // Fills
        foreach ($node['fills'] ?? [] as $fill) {
            if (($fill['visible'] ?? true) === false) continue;
            $fill_data = ['type' => $fill['type'] ?? 'SOLID', 'color' => null, 'opacity' => $fill['opacity'] ?? 1];
            if (($fill['type'] ?? '') === 'SOLID' && isset($fill['color'])) {
                $fill_data['color'] = self::rgb_to_hex($fill['color']);
            }
            $styles['fills'][] = $fill_data;
        }

        // Strokes
        foreach ($node['strokes'] ?? [] as $stroke) {
            if (($stroke['visible'] ?? true) === false) continue;
            $stroke_data = ['type' => $stroke['type'] ?? 'SOLID', 'color' => null, 'weight' => $node['strokeWeight'] ?? 1];
            if (($stroke['type'] ?? '') === 'SOLID' && isset($stroke['color'])) {
                $stroke_data['color'] = self::rgb_to_hex($stroke['color']);
            }
            $styles['strokes'][] = $stroke_data;
        }

        // Corner radius
        if (isset($node['cornerRadius'])) {
            $styles['cornerRadius'] = $node['cornerRadius'];
        } elseif (isset($node['rectangleCornerRadii'])) {
            $styles['cornerRadius'] = $node['rectangleCornerRadii'];
        }

        // Effects
        foreach ($node['effects'] ?? [] as $effect) {
            if (($effect['visible'] ?? true) === false) continue;
            $styles['effects'][] = [
                'type'   => $effect['type'] ?? '',
                'color'  => isset($effect['color']) ? self::rgba_to_string($effect['color']) : null,
                'offset' => $effect['offset'] ?? null,
                'radius' => $effect['radius'] ?? 0,
                'spread' => $effect['spread'] ?? 0,
            ];
        }

        // Text styles
        if (($node['type'] ?? '') === 'TEXT') {
            $style_node = $node['style'] ?? [];
            $styles['fontFamily']    = $style_node['fontFamily'] ?? null;
            $styles['fontWeight']    = $style_node['fontWeight'] ?? null;
            $styles['fontSize']      = $style_node['fontSize'] ?? null;
            $styles['lineHeight']    = $style_node['lineHeightPx'] ?? null;
            $styles['letterSpacing'] = $style_node['letterSpacing'] ?? null;
            $styles['textAlign']     = $style_node['textAlignHorizontal'] ?? null;

            // Text color from fills
            if (!empty($node['fills']) && ($node['fills'][0]['type'] ?? '') === 'SOLID') {
                $styles['color'] = self::rgb_to_hex($node['fills'][0]['color']);
            }
        }

        return $styles;
    }

    /**
     * Recursively collect design tokens from the tree
     */
    private static function collect_tokens($node, &$colors, &$fonts, &$spacing, &$radii, &$effects) {
        // Colors from fills
        foreach ($node['fills'] ?? [] as $fill) {
            if (($fill['type'] ?? '') === 'SOLID' && isset($fill['color'])) {
                $hex = self::rgb_to_hex($fill['color']);
                if (!isset($colors[$hex])) {
                    $colors[$hex] = [
                        'name'  => self::color_name($hex, count($colors)),
                        'type'  => 'color',
                        'value' => ['hex' => $hex],
                    ];
                }
            }
        }

        // Typography from text nodes
        if (($node['type'] ?? '') === 'TEXT' && isset($node['style'])) {
            $style = $node['style'];
            $font_key = ($style['fontFamily'] ?? '') . '-' . ($style['fontWeight'] ?? '') . '-' . ($style['fontSize'] ?? '');
            if (!empty($style['fontFamily']) && !isset($fonts[$font_key])) {
                $fonts[$font_key] = [
                    'name'  => $node['name'] ?? $font_key,
                    'type'  => 'typography',
                    'value' => [
                        'fontFamily'    => $style['fontFamily'],
                        'fontWeight'    => (string)($style['fontWeight'] ?? 400),
                        'fontSize'      => $style['fontSize'] ?? 16,
                        'lineHeight'    => $style['lineHeightPx'] ?? null,
                        'letterSpacing' => $style['letterSpacing'] ?? 0,
                    ],
                ];
            }
        }

        // Spacing from auto-layout
        $layout_mode = $node['layoutMode'] ?? 'NONE';
        if ($layout_mode !== 'NONE') {
            foreach (['paddingTop', 'paddingRight', 'paddingBottom', 'paddingLeft', 'itemSpacing'] as $prop) {
                $val = $node[$prop] ?? 0;
                if ($val > 0) $spacing[$val] = true;
            }
        }

        // Corner radii
        $radius = $node['cornerRadius'] ?? 0;
        if ($radius > 0) $radii[$radius] = true;

        // Effects
        foreach ($node['effects'] ?? [] as $effect) {
            if (($effect['visible'] ?? true) === false) continue;
            $key = ($effect['type'] ?? '') . '-' . ($effect['radius'] ?? 0);
            if (!isset($effects[$key])) {
                $effects[$key] = [
                    'name'  => self::effect_name($effect, count($effects)),
                    'type'  => 'effect',
                    'value' => [[
                        'type'   => $effect['type'] ?? '',
                        'color'  => isset($effect['color']) ? self::rgba_to_string($effect['color']) : null,
                        'offset' => $effect['offset'] ?? null,
                        'radius' => $effect['radius'] ?? 0,
                        'spread' => $effect['spread'] ?? 0,
                    ]],
                ];
            }
        }

        // Recurse
        foreach ($node['children'] ?? [] as $child) {
            self::collect_tokens($child, $colors, $fonts, $spacing, $radii, $effects);
        }
    }

    // ── Helpers ──

    public static function rgb_to_hex($color) {
        $r = round(($color['r'] ?? 0) * 255);
        $g = round(($color['g'] ?? 0) * 255);
        $b = round(($color['b'] ?? 0) * 255);
        return '#' . str_pad(dechex($r), 2, '0', STR_PAD_LEFT)
                    . str_pad(dechex($g), 2, '0', STR_PAD_LEFT)
                    . str_pad(dechex($b), 2, '0', STR_PAD_LEFT);
    }

    public static function rgba_to_string($color) {
        $r = round(($color['r'] ?? 0) * 255);
        $g = round(($color['g'] ?? 0) * 255);
        $b = round(($color['b'] ?? 0) * 255);
        $a = round(($color['a'] ?? 1), 2);
        return "rgba({$r}, {$g}, {$b}, {$a})";
    }

    private static function color_name($hex, $index) {
        return 'color-' . ltrim($hex, '#');
    }

    private static function effect_name($effect, $index) {
        $type = strtolower(str_replace('_', '-', $effect['type'] ?? 'effect'));
        return $type . '-' . ($index + 1);
    }

    private static function format_spacing($spacing_set) {
        $tokens = [];
        $values = array_keys($spacing_set);
        sort($values);
        foreach ($values as $val) {
            $tokens[] = ['name' => "spacing-{$val}", 'type' => 'spacing', 'value' => $val];
        }
        return $tokens;
    }

    private static function format_radii($radii_set) {
        $tokens = [];
        $values = array_keys($radii_set);
        sort($values);
        foreach ($values as $val) {
            $tokens[] = ['name' => "radius-{$val}", 'type' => 'borderRadius', 'value' => $val];
        }
        return $tokens;
    }
}
