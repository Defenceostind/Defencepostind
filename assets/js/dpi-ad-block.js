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
  var ResizableBox = components.ResizableBox;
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

  function clamp(val, min, max, fallback) {
    var n = parseInt(val, 10);
    if (isNaN(n)) return fallback;
    return Math.max(min, Math.min(max, n));
  }

  function resolveDims(attrs) {
    var pKey = attrs.preset && presets[attrs.preset] ? attrs.preset : 'fluid';
    if (pKey === 'custom') {
      var cw = clamp(attrs.customWidth, 180, 1200, 728);
      var ch = clamp(attrs.customHeight, 50, 600, 90);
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

  var miniInputStyle = {
    height: '28px',
    padding: '2px 7px',
    fontSize: '11.5px',
    borderRadius: '6px',
    border: '1px solid #cbd5e1',
    background: '#ffffff',
    color: '#0f172a',
    boxSizing: 'border-box'
  };

  blocks.registerBlockType('defencepostind/ad-space', {
    title: __('DPI Ad Space', 'defencepostind'),
    description: __('Insert a resizable, responsive ad slot anywhere in this article. Dedicated slots auto-appear in your WP Admin Dashboard.', 'defencepostind'),
    icon: 'megaphone',
    category: 'widgets',
    keywords: ['ad', 'adsense', 'banner', 'sponsor', 'monetize', 'dpi'],
    supports: {
      html: false,
      multiple: true,
      reusable: true
    },
    attributes: {
      mode: { type: 'string', default: 'dedicated' },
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
      var isSelected = props.isSelected;

      element.useEffect(function () {
        if (attrs.mode === 'dedicated' && !attrs.slotId) {
          setAttributes({ slotId: genSlotId() });
        }
      }, [attrs.mode, attrs.slotId]);

      var dims = resolveDims(attrs);
      var isDedicated = attrs.mode === 'dedicated';
      var marginAlign = attrs.align === 'left' ? '0 auto 0 0' : (attrs.align === 'right' ? '0 0 0 auto' : '0 auto');
      var previewTitle = (attrs.label || '').trim() || (isDedicated ? __('Dedicated Post Ad Slot', 'defencepostind') : __('Shared Mid-Article Ad Slot', 'defencepostind'));

      var blockProps = useBlockProps({
        style: {
          display: 'block',
          margin: '1.25rem 0',
          width: '100%',
          maxWidth: '100%',
          boxSizing: 'border-box'
        }
      });

      var boxStyle = {
        border: isSelected ? '2px dashed #ea580c' : '1.5px dashed #ea580c',
        borderRadius: '12px',
        background: 'rgba(255, 247, 237, 0.8)',
        padding: '12px 14px',
        boxSizing: 'border-box',
        display: 'flex',
        flexDirection: 'column',
        alignItems: 'center',
        justifyContent: 'center',
        textAlign: 'center',
        gap: '6px',
        maxWidth: '100%',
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
            help: __('Drag the right/bottom handles on the ad box or pick Custom below.', 'defencepostind'),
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

      // Compact inline controls directly inside the block (no sidebar hunting needed!)
      var inlineBar = el(
        'div',
        {
          onMouseDown: function (e) { e.stopPropagation(); },
          onClick: function (e) { e.stopPropagation(); },
          style: {
            display: 'flex',
            flexWrap: 'wrap',
            alignItems: 'center',
            justifyContent: 'center',
            gap: '6px',
            marginTop: '4px',
            maxWidth: '100%'
          }
        },
        el(
          'select',
          {
            value: attrs.mode,
            'aria-label': __('Slot Mode', 'defencepostind'),
            style: miniInputStyle,
            onChange: function (e) {
              var val = e.target.value;
              var next = { mode: val };
              if (val === 'dedicated' && !attrs.slotId) {
                next.slotId = genSlotId();
              }
              setAttributes(next);
            }
          },
          el('option', { value: 'shared' }, __('Shared Slot', 'defencepostind')),
          el('option', { value: 'dedicated' }, __('Dedicated (This Post)', 'defencepostind'))
        ),
        el('input', {
          type: 'text',
          value: attrs.label || '',
          placeholder: __('Slot label (optional)…', 'defencepostind'),
          'aria-label': __('Slot Label', 'defencepostind'),
          style: Object.assign({}, miniInputStyle, { width: '165px', maxWidth: '100%' }),
          onChange: function (e) {
            setAttributes({ label: e.target.value });
          }
        }),
        el(
          'select',
          {
            value: attrs.preset,
            'aria-label': __('Ad Size Preset', 'defencepostind'),
            style: miniInputStyle,
            onChange: function (e) {
              setAttributes({ preset: e.target.value });
            }
          },
          el('option', { value: 'fluid' }, __('Fluid / Auto', 'defencepostind')),
          el('option', { value: '728x90' }, '728 × 90'),
          el('option', { value: '336x280' }, '336 × 280'),
          el('option', { value: '300x250' }, '300 × 250'),
          el('option', { value: '300x400' }, '300 × 400'),
          el('option', { value: 'custom' }, __('Custom W×H', 'defencepostind'))
        ),
        attrs.preset === 'custom' && el(
          'span',
          { style: { display: 'inline-flex', alignItems: 'center', gap: '4px', fontSize: '11px', color: '#475569' } },
          el('input', {
            type: 'number',
            min: 180,
            max: 1200,
            step: 10,
            value: attrs.customWidth || 728,
            'aria-label': __('Custom Width (px)', 'defencepostind'),
            style: Object.assign({}, miniInputStyle, { width: '64px', textAlign: 'center' }),
            onChange: function (e) {
              setAttributes({ customWidth: clamp(e.target.value, 180, 1200, 728) });
            }
          }),
          el('span', null, '×'),
          el('input', {
            type: 'number',
            min: 50,
            max: 600,
            step: 10,
            value: attrs.customHeight || 90,
            'aria-label': __('Custom Height (px)', 'defencepostind'),
            style: Object.assign({}, miniInputStyle, { width: '58px', textAlign: 'center' }),
            onChange: function (e) {
              setAttributes({ customHeight: clamp(e.target.value, 50, 600, 90) });
            }
          }),
          el('span', null, 'px')
        )
      );

      var innerPreview = el(
        'div',
        { style: Object.assign({}, boxStyle, { width: '100%', minHeight: '100%', overflow: 'hidden' }) },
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
          el('span', { style: { fontSize: '11px', fontFamily: 'monospace', color: '#475569', fontWeight: 700 } }, dims.label)
        ),
        el('strong', { style: { fontSize: '13.5px', color: '#0f172a' } }, previewTitle),
        inlineBar,
        el(
          'span',
          { style: { fontSize: '10.5px', color: '#64748b' } },
          isDedicated
            ? __('Click Save Draft / Update to show in Dashboard → Ads & Monetization (ID: ', 'defencepostind') + (attrs.slotId || 'auto') + ')'
            : __('Uses Shared “Mid-Article Inline Banner” in Dashboard • Drag edges to resize.', 'defencepostind')
        )
      );

      var resizableWrap = ResizableBox
        ? el(
            ResizableBox,
            {
              size: {
                width: dims.width === 0 ? '100%' : dims.width,
                height: Math.max(118, dims.height)
              },
              minWidth: 240,
              maxWidth: '100%',
              minHeight: 118,
              maxHeight: 600,
              enable: {
                top: false,
                right: true,
                bottom: true,
                left: true,
                topRight: false,
                bottomRight: true,
                bottomLeft: true,
                topLeft: false
              },
              showHandle: isSelected,
              style: { maxWidth: '100%', margin: marginAlign, boxSizing: 'border-box' },
              onResizeStop: function (event, direction, elt) {
                var parentMax = (elt && elt.parentElement && elt.parentElement.clientWidth) ? elt.parentElement.clientWidth : 1200;
                var clampedW = Math.min(parentMax, elt.offsetWidth);
                var newW = clamp(Math.round(clampedW / 10) * 10, 180, 1200, 728);
                var newH = clamp(Math.round(elt.offsetHeight / 10) * 10, 50, 600, 90);
                setAttributes({
                  preset: 'custom',
                  customWidth: newW,
                  customHeight: newH
                });
              }
            },
            innerPreview
          )
        : el('div', { style: { width: dims.width === 0 ? '100%' : dims.width + 'px', maxWidth: '100%', margin: marginAlign } }, innerPreview);

      return el(
        element.Fragment,
        null,
        inspector,
        el('div', blockProps, resizableWrap)
      );
    },
    save: function () {
      // Dynamic block rendered server-side via inc/inline-ads.php.
      return null;
    }
  });
})(window.wp.blocks, window.wp.element, window.wp.blockEditor, window.wp.components, window.wp.i18n);
