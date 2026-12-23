(function (wp) {
  'use strict';

  if (!wp || !wp.data || !wp.element || !wp.plugins || !wp.components) {
    return;
  }

  var el = wp.element.createElement;
  var __ = wp.i18n ? wp.i18n.__ : function (s) { return s; };
  var useSelect = wp.data.useSelect;
  var registerPlugin = wp.plugins.registerPlugin;
  var Button = wp.components.Button;
  var ToggleControl = wp.components.ToggleControl;
  var PluginPrePublishPanel = (wp.editor && wp.editor.PluginPrePublishPanel) || (wp.editPost && wp.editPost.PluginPrePublishPanel);
  var PluginPostStatusInfo = (wp.editor && wp.editor.PluginPostStatusInfo) || (wp.editPost && wp.editPost.PluginPostStatusInfo);
  var PluginDocumentSettingPanel = (wp.editor && wp.editor.PluginDocumentSettingPanel) || (wp.editPost && wp.editPost.PluginDocumentSettingPanel);

  var cfg = window.dpiCatGuardConfig || {};
  var uncatId = parseInt(cfg.uncatId, 10) || 1;
  var canFeatureHero = Boolean(cfg.canFeatureHero);
  var heroMax = parseInt(cfg.heroMax, 10) || 4;

  function isUncategorizedOnly(cats) {
    if (!Array.isArray(cats) || cats.length === 0) {
      return true;
    }
    return cats.length === 1 && parseInt(cats[0], 10) === uncatId;
  }

  function openCategorySidebar() {
    try {
      var editPostDispatch = wp.data.dispatch('core/edit-post');
      var editorDispatch = wp.data.dispatch('core/editor');
      if (editorDispatch && editorDispatch.closePublishSidebar) {
        editorDispatch.closePublishSidebar();
      } else if (editPostDispatch && editPostDispatch.closePublishSidebar) {
        editPostDispatch.closePublishSidebar();
      }
      if (editPostDispatch && editPostDispatch.openGeneralSidebar) {
        editPostDispatch.openGeneralSidebar('edit-post/document');
      }
    } catch (e) {}
  }

  // 1. Visual warning inside the Gutenberg Pre-Publish slide-over panel
  if (PluginPrePublishPanel) {
    registerPlugin('dpi-prepublish-category-guard', {
      render: function () {
        var data = useSelect(function (select) {
          var ed = select('core/editor');
          if (!ed) return { isPost: false, uncat: false };
          return {
            isPost: ed.getCurrentPostType() === 'post',
            uncat: isUncategorizedOnly(ed.getEditedPostAttribute('categories'))
          };
        }, []);

        if (!data.isPost || !data.uncat) {
          return null;
        }

        return el(
          PluginPrePublishPanel,
          {
            title: __('Defence Desk Category Missing', 'defencepostind'),
            initialOpen: true,
            icon: 'warning'
          },
          el(
            'div',
            {
              style: {
                padding: '10px 12px',
                borderRadius: '8px',
                background: '#fef2f2',
                border: '1px solid #fecaca',
                color: '#991b1b',
                fontSize: '12.5px',
                lineHeight: '1.45'
              }
            },
            el('strong', { style: { display: 'block', marginBottom: '4px' } }, __('⚠️ Publishing as “Uncategorized”', 'defencepostind')),
            el('p', { style: { margin: '0 0 10px' } }, __('No Defence Desk (Air Power, Naval, Armor, Strategy, etc.) is selected. Pick a category before publishing or continue anyway.', 'defencepostind')),
            el(
              Button,
              {
                variant: 'secondary',
                isSmall: true,
                onClick: function () {
                  openCategorySidebar();
                }
              },
              __('Cancel & Pick Category', 'defencepostind')
            )
          )
        );
      }
    });
  }

  // 2. Final Cancel / Publish confirmation prompt when publishing an Uncategorized post
  var editorDispatch = wp.data.dispatch('core/editor');
  if (editorDispatch && typeof editorDispatch.savePost === 'function' && !editorDispatch.savePost._dpiGuarded) {
    var origSavePost = editorDispatch.savePost;
    var guardedSavePost = function (options) {
      if (options && options.isAutosave) {
        return origSavePost.apply(this, arguments);
      }
      var ed = wp.data.select('core/editor');
      if (!ed) {
        return origSavePost.apply(this, arguments);
      }
      var postType = ed.getCurrentPostType();
      var editedStatus = ed.getEditedPostAttribute('status');
      var cats = ed.getEditedPostAttribute('categories');

      if (postType === 'post' && editedStatus === 'publish' && isUncategorizedOnly(cats)) {
        var ok = window.confirm(
          __('⚠️ You are about to publish this post as “Uncategorized” (no Defence Desk selected).\n\nClick OK to Publish anyway, or Cancel to select a category first.', 'defencepostind')
        );
        if (!ok) {
          var prevStatus = ed.getCurrentPostAttribute('status') || 'draft';
          if (prevStatus !== 'publish') {
            editorDispatch.editPost({ status: prevStatus });
          }
          openCategorySidebar();
          return Promise.resolve();
        }
      }
      return origSavePost.apply(this, arguments);
    };
    guardedSavePost._dpiGuarded = true;
    editorDispatch.savePost = guardedSavePost;
  }

  // 3. One-click "Pin to Hero Slider" toggle right in the top Status/Summary box (Admins & Editors)
  var HeroHostPanel = PluginPostStatusInfo || PluginDocumentSettingPanel;
  if (HeroHostPanel && ToggleControl && canFeatureHero) {
    registerPlugin('dpi-hero-slider-toggle', {
      render: function () {
        var heroState = useSelect(function (select) {
          var ed = select('core/editor');
          if (!ed) return { isPost: false, sticky: false };
          return {
            isPost: ed.getCurrentPostType() === 'post',
            sticky: Boolean(ed.getEditedPostAttribute('sticky'))
          };
        }, []);

        if (!heroState.isPost) {
          return null;
        }

        var panelProps = PluginPostStatusInfo
          ? { className: 'dpi-hero-status-row' }
          : { name: 'dpi-hero-slider-panel', title: __('Hero Slider (Featured)', 'defencepostind'), icon: 'star-filled' };

        return el(
          HeroHostPanel,
          panelProps,
          el(
            'div',
            { style: { width: '100%', paddingTop: '6px' } },
            el(ToggleControl, {
              label: __('Pin to Hero Slider (Main Featured)', 'defencepostind'),
              checked: heroState.sticky,
              help: __('Max ' + heroMax + ' pinned (oldest auto-unpins). Excluded from duplicating below.', 'defencepostind'),
              onChange: function (val) {
                wp.data.dispatch('core/editor').editPost({ sticky: Boolean(val) });
              }
            })
          )
        );
      }
    });
  }
})(window.wp);
