(function (blocks, element, blockEditor, components, i18n) {
  'use strict';

  var el = element.createElement;
  var __ = i18n.__;
  var useBlockProps = blockEditor.useBlockProps;
  var InspectorControls = blockEditor.InspectorControls;
  var PanelBody = components.PanelBody;
  var SelectControl = components.SelectControl;
  var TextControl = components.TextControl;
  var RangeControl = components.RangeControl;
  var ExternalLink = components.ExternalLink;

  var cfg = window.dpiAdBlockConfig || {};
  var presets = cfg.presets || {
    fluid: { label: 'Fluid / Responsive (Auto Width)', width: 0, height: 110, kind: 'banner' },
    '728x90': { label: 'Leaderboard Banner (728 × 90)', width: 728, height: 90, kind: 'banner' },
    '336x280': { label: 'Large Rectangle (336 × 280)', width: 336, height: 280, kind: 'rect' },
    '300x250': { label: 'Medium Rectangle (300 × 250)', width: 300, height: 250, kind: 'rect' },
    '300x400': { label: 'Vertical Card (300 × 400)', width: 300, height: 400, kind: 'rect' },
    custom: { label: 'Custom Size (Width × Height px)', width: 728, height: 90, kind: 'banner' }
  };

  var presetOptions = Object.keys(presets).map(function (k) {
    return { label: presets[k].label, value: k };
  });

  function genSlotId() {
    return 'ad_' + Math.random().toString(36).slice(2, 8);
  }

  function resolveDims(attrs) {
    var pKey = attrs.preset && presets[attrs.preset] ? attrs.preset : 'fluid';
    if (pKey === 'custom') {
      var cw = Math.max(180, Math.min(1200, parseInt(attrs.customWidth, 10) || 728));
      var ch = Math.max(50, Math.min(600, parseInt(attrs.customHeight, 10) || 90));
      return {
        width: cw,
        height: ch,
        label: cw + ' × ' + ch + ' px'
      };
    }
    var p = presets[pKey];
    return {
      width: p.width,
      height: p.height,
      label: p.width === 0 ? 'Responsive / Fluid' : p.width + ' × ' + p.height + ' px'
    };
  }

  blocks.registerBlockType('defencepostind/ad-space', {
    title: __('DPI Ad Space', 'defencepostind'),
    description: __('Insert a responsive ad slot anywhere in this article. Dedicated slots auto-appear in your WP Admin Dashboard.', 'defencepostind'),
    icon: 'megaphone',
    category: 'widgets',
    keywords: ['ad', 'adsense', 'banner', 'sponsor', 'monetize', 'dpi'],
    supports: {
      html: false,
      multiple: true,
      reusable: true
    },
    attributes: {
      mode: { type: 'string', default: 'shared' },
      slotId: { type: 'string', default: '' },
      label: { type: 'string', default: '' },
      preset: { type: 'string', default: 'fluid' },
      customWidth: { type: 'number', default: 728 },
      customHeight: { type: 'number', default: 90 },
      align: { type: 'string', default: 'center' }
    },
    edit: function (props) {
      var attrs = props.attributes;
      var setAttributes = props.setAttributes;

      element.useEffect(function () {
        if (attrs.mode === 'dedicated' && !attrs.slotId) {
          setAttributes({ slotId: genSlotId() });
        }
      }, [attrs.mode, attrs.slotId]);

      var dims = resolveDims(attrs);
      var isDedicated = attrs.mode === 'dedicated';
      var alignJustify = attrs.align === 'left' ? 'flex-start' : (attrs.align === 'right' ? 'flex-end' : 'center');
      var previewTitle = (attrs.label || '').trim() || (isDedicated ? __('Dedicated Post Ad Slot', 'defencepostind') : __('Shared Mid-Article Ad Slot', 'defencepostind'));

      var blockProps = useBlockProps({
        style: {
          display: 'flex',
          justifyContent: alignJustify,
          margin: '1.25rem 0',
          width: '100%'
        }
      });

      var cardStyle = {
        width: '100%',
        maxWidth: dims.width === 0 ? '100%' : dims.width + 'px',
        minHeight: Math.min(260, Math.max(82, dims.height)) + 'px',
        border: '1.5px dashed #ea580c',
        borderRadius: '12px',
        background: 'rgba(255, 247, 237, 0.72)',
        padding: '14px 18px',
        boxSizing: 'border-box',
        display: 'flex',
        flexDirection: 'column',
        alignItems: 'center',
        justifyContent: 'center',
        textAlign: 'center',
        gap: '4px',
        fontFamily: 'system-ui, -apple-system, sans-serif'
      };

      var inspector = el(
        InspectorControls,
        null,
        el(
          PanelBody,
          { title: __('Ad Space Settings', 'defencepostind'), initialOpen: true },
          el(SelectControl, {
            label: __('Slot Mode', 'defencepostind'),
            value: attrs.mode,
            options: [
              { label: __('Shared (1 code fills all posts)', 'defencepostind'), value: 'shared' },
              { label: __('Dedicated (unique slot for this post)', 'defencepostind'), value: 'dedicated' }
            ],
            help: isDedicated
              ? __('Auto-appears as its own card inside WP Admin Dashboard → Ads & Monetization when you save.', 'defencepostind')
              : __('Uses the shared “Mid-Article Inline Banner” slot inside WP Admin Dashboard → Ads & Monetization.', 'defencepostind'),
            onChange: function (val) {
              var next = { mode: val };
              if (val === 'dedicated' && !attrs.slotId) {
                next.slotId = genSlotId();
              }
              setAttributes(next);
            }
          }),
          el(TextControl, {
            label: __('Slot Label (Optional)', 'defencepostind'),
            value: attrs.label,
            placeholder: __('e.g. After Specs Table', 'defencepostind'),
            help: isDedicated ? __('Leave blank to auto-name using the post title.', 'defencepostind') : __('Shown on the placeholder preview card.', 'defencepostind'),
            onChange: function (val) {
              setAttributes({ label: val });
            }
          }),
          el(SelectControl, {
            label: __('Ad Size Preset', 'defencepostind'),
            value: attrs.preset,
            options: presetOptions,
            help: __('Automatically adapts on mobile, tablets & foldable screens.', 'defencepostind'),
            onChange: function (val) {
              setAttributes({ preset: val });
            }
          }),
          attrs.preset === 'custom' && el(
            element.Fragment,
            null,
            el(RangeControl, {
              label: __('Custom Width (px, desktop max)', 'defencepostind'),
              value: attrs.customWidth || 728,
              min: 180,
              max: 1200,
              step: 10,
              onChange: function (val) {
                setAttributes({ customWidth: val });
              }
            }),
            el(RangeControl, {
              label: __('Custom Height (px)', 'defencepostind'),
              value: attrs.customHeight || 90,
              min: 50,
              max: 600,
              step: 10,
              onChange: function (val) {
                setAttributes({ customHeight: val });
              }
            })
          ),
          el(SelectControl, {
            label: __('Alignment', 'defencepostind'),
            value: attrs.align,
            options: [
              { label: __('Center (Recommended)', 'defencepostind'), value: 'center' },
              { label: __('Left', 'defencepostind'), value: 'left' },
              { label: __('Right', 'defencepostind'), value: 'right' }
            ],
            onChange: function (val) {
              setAttributes({ align: val });
            }
          }),
          cfg.dashboardUrl && el(
            'div',
            { style: { marginTop: '8px', fontSize: '12px' } },
            el(ExternalLink, { href: cfg.dashboardUrl }, __('Manage Ad Code in Dashboard', 'defencepostind'))
          )
        )
      );

      var preview = el(
        'div',
        { style: cardStyle },
        el(
          'div',
          { style: { display: 'flex', alignItems: 'center', gap: '6px', flexWrap: 'wrap', justifyContent: 'center' } },
          el(
            'span',
            {
              style: {
                background: isDedicated ? '#ea580c' : '#0f172a',
                color: '#fff',
                fontSize: '10px',
                fontWeight: 800,
                textTransform: 'uppercase',
                letterSpacing: '0.06em',
                padding: '2px 7px',
                borderRadius: '4px'
              }
            },
            isDedicated ? __('Dedicated Slot', 'defencepostind') : __('Shared Slot', 'defencepostind')
          ),
          el('span', { style: { fontSize: '11px', fontFamily: 'monospace', color: '#64748b' } }, dims.label)
        ),
        el('strong', { style: { fontSize: '14px', color: '#0f172a' } }, previewTitle),
        el(
          'span',
          { style: { fontSize: '11.5px', color: '#64748b' } },
          isDedicated
            ? __('Saves automatically to WP Admin Dashboard → Ads & Monetization (ID: ', 'defencepostind') + (attrs.slotId || 'auto') + ')'
            : __('Adapts across desktop, tablet, phone & foldable screens.', 'defencepostind')
        )
      );

      return el(
        element.Fragment,
        null,
        inspector,
        el('div', blockProps, preview)
      );
    },
    save: function () {
      // Dynamic block rendered server-side via inc/inline-ads.php.
      return null;
    }
  });
})(window.wp.blocks, window.wp.element, window.wp.blockEditor, window.wp.components, window.wp.i18n);
