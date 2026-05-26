(($) => {
  // Media picker for term icon URL field.
  $(document).on('focus', '#txla_icon_url', function () {
    const input = this;

    if (input.dataset.txlaBound) {
      return;
    }

    input.dataset.txlaBound = '1';

    $('<button type="button" class="button txla-media-picker" style="margin-left:8px;">Upload</button>')
      .insertAfter(input)
      .on('click', function () {
        const frame = wp.media({
          title: txlaAdmin.mediaTitle,
          button: { text: txlaAdmin.mediaButton },
          multiple: false,
        });

        frame.on('select', () => {
          const attachment = frame.state().get('selection').first().toJSON();
          input.value = attachment.url || '';
        });

        frame.open();
      });
  });

  // Settings tab navigation.
  $(document).on('click', '.txla-tabs__tab', function () {
    const tab = $(this).data('txla-tab');
    if (!tab) return;

    $('.txla-tabs__tab').removeClass('is-active');
    $(this).addClass('is-active');

    $('.txla-tab-panel').removeClass('is-active');
    $(`.txla-tab-panel[data-txla-panel="${tab}"]`).addClass('is-active');

    if (window.history && window.history.replaceState) {
      const url = new URL(window.location.href);
      url.hash = `tab-${tab}`;
      window.history.replaceState({}, '', url.toString());
    }
  });

  // Restore active tab from hash if present.
  $(function () {
    const hash = (window.location.hash || '').replace('#tab-', '');
    if (hash) {
      const tab = $(`.txla-tabs__tab[data-txla-tab="${hash}"]`);
      if (tab.length) tab.trigger('click');
    }
  });
})(jQuery);
