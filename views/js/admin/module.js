/**
 * GC Vatnumber
 * Module for PrestaShop E-Commerce Software
 *
 * @author    Markus Engel <info@onlineshop-module.de>
 * @copyright Copyright (c) 2026, Onlineshop-Module.de
 * @license   commercial, see licence.txt
 */
const gc_vatnumber = {
  init: () => {
    const info_panel = $('.info_panel');
    const cronjob_container = $('.cronjobs .job');
    const btn_change_license_code = $('#btn_change_license_code');
    const help_link = $('.toolbar-icons .btn-help');

    info_panel.find('.panel-footer .expand_info').on('click', (e) => {
      e.preventDefault();

      const element = $(e.currentTarget);

      if (!info_panel.hasClass('closed')) {
        info_panel.addClass('closed');

        element.find('i').text('expand_more');

        localStorage.setItem('toggle_gc_header', 'closed');
      } else {
        info_panel.removeClass('closed');

        element.find('i').text('expand_less');

        localStorage.setItem('toggle_gc_header', 'opened');
      }
    });

    const toggle_gc_header = localStorage.getItem('toggle_gc_header');

    if (toggle_gc_header == 'closed') {
      info_panel.addClass('closed');

      info_panel.find('.panel-footer .expand_info i').text('expand_more');
    }

    cronjob_container.find('.job_open').on('click', (e) => {
      e.preventDefault();

      const element = $(e.currentTarget);

      element.hide().closest('.job').find('.job_body').show();

      $('.job_close').show();
    });

    cronjob_container.find('.job_close').on('click', (e) => {
      e.preventDefault();

      const element = $(e.currentTarget);

      element.hide().closest('.job_body').hide();

      $('.job_open').show();
    });

    btn_change_license_code.on('click', (e) => {
      if (window.confirm(txtUpdateLicenseCode)) {
        return true;
      } else {
        e.preventDefault();

        return false;
      }
    });

    $('input[name="payment[awaiting_payment]"]').on('change', (e) => {
      gc_vatnumber.togglePaymentRow();
    });

    $('input[name="payment[show_payment_logo]"]').on('change', (e) => {
      gc_vatnumber.toggleLogoRow();
    });

    gc_vatnumber.togglePaymentRow();
    gc_vatnumber.toggleLogoRow();

    gc_vatnumber.rearrangeTabs();
    gc_vatnumber.initEuCountries();

    $(help_link).attr('target', '_blank');
  },

  togglePaymentRow: () => {
    gc_vatnumber.toggleRow('input[name="payment[awaiting_payment]"]', '.awaiting_payment_os_row');
  },

  toggleLogoRow: () => {
    gc_vatnumber.toggleRow('input[name="payment[show_payment_logo]"]', '.payment_logo_row');
  },

  toggleRow: (radioSelector, rowSelector) => {
    if ($(radioSelector).length === 0) {
      return;
    }

    let currentValue = $(radioSelector + ':checked').val();

    if (currentValue == value) {
      $(rowSelector).show();
    } else {
      $(rowSelector).hide();
    }
  },

  initEuCountries: () => {
    $('.gc-eu-countries').each((_, element) => {
      const root = $(element);
      const search = root.find('.gc-eu-countries__search');
      const zone = root.find('.gc-eu-countries__zone');
      const toggle = root.find('.gc-eu-countries__toggle-visible');

      const visibleCheckboxes = () => root.find('tbody input[type="checkbox"]').filter((_, element) => {
        const row = element.closest('tr');

        return row && !row.classList.contains('d-none') && !element.disabled;
      });

      const applyFilter = () => {
        const query = String(search.val() || '').trim().toLowerCase();
        const selectedZone = String(zone.val() || '');

        root.find('tbody tr').each((__, row) => {
          const $row = $(row);
          const name = String($row.attr('data-name') || '');
          const iso = String($row.attr('data-iso') || '');
          const rowZone = String($row.attr('data-zone') || '');
          const matchesQuery = query === '' || name.indexOf(query) !== -1 || iso.indexOf(query) !== -1;
          const matchesZone = selectedZone === '' || rowZone === selectedZone;

          $row.toggleClass('d-none', !(matchesQuery && matchesZone));
        });

        syncToggle();
      };

      const syncToggle = () => {
        const boxes = visibleCheckboxes();
        const checked = boxes.filter((_, element) => element.checked).length;
        const input = toggle.get(0);

        if (!input) {
          return;
        }

        input.checked = boxes.length > 0 && checked === boxes.length;
        input.indeterminate = checked > 0 && checked < boxes.length;
      };

      const setVisible = (checked) => {
        visibleCheckboxes().each((_, element) => {
          element.checked = checked;
        });
        syncToggle();
      };

      search.on('keydown', (event) => {
        if (event.key === 'Enter') {
          event.preventDefault();
        }
      });
      search.on('input', applyFilter);
      zone.on('change', applyFilter);
      root.on('change', 'tbody input[type="checkbox"]', syncToggle);
      toggle.on('change', () => setVisible(toggle.prop('checked')));

      root.on('click', 'thead [data-sort]', (event) => {
        const key = String($(event.currentTarget).attr('data-sort') || '');
        const tbody = root.find('tbody');
        const rows = tbody.find('tr').get();
        const direction = root.attr('data-sort-key') === key && root.attr('data-sort-dir') === 'asc' ? 'desc' : 'asc';

        rows.sort((left, right) => {
          const leftValue = String($(left).attr('data-' + key) || '');
          const rightValue = String($(right).attr('data-' + key) || '');
          const result = leftValue.localeCompare(rightValue, undefined, {numeric: true, sensitivity: 'base'});

          return direction === 'asc' ? result : -result;
        });

        tbody.append(rows);
        root.attr('data-sort-key', key);
        root.attr('data-sort-dir', direction);
      });

      syncToggle();
    });
  },

  rearrangeTabs: () => {
    if (
      typeof tabClassnames === 'undefined'
      || tabClassnames.length === 0
    ) {
      return;
    }

    for (classname of tabClassnames) {
      let id = 'subtab-' + classname;
      let menuItem = $('#head_tabs #' + id).parent();

      if (menuItem.length === 0) {
        continue;
      }

      $('#head_tabs .nav:first-child').append(menuItem);
    };
  }
}

$(() => {
  $('#info_panel').before($('#header-multishop'));
  $('#info_panel').after($('#head_tabs'));
  $('#head_tabs').append($('.info_buttons'));

  for (const key in menuIcons) {
    let menuItem = $('#head_tabs .nav a#subtab-' + key);

    if (menuItem.length === 0) {
      continue;
    }

    let icon = menuIcons[key];

    menuItem.prepend('<i class="material-icons">' + icon + '</i> ');
  }

  gc_vatnumber.init();

  /**
   * Custom javascript here:
   */

});
