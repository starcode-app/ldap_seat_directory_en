let page_map = {
    'pages/01_contact/contact_cards.php': '#page_contact_cards',
    'pages/02_floor_view/floor_view.php': '#page_floor_view',
    'pages/03_floor_edit/floor_editor.php': '#page_floor_editor',
    'pages/04_floor_design/floor_design.php': '#page_floor_design',
    'pages/05_hidden/hidden_contacts.php': '#page_hidden_contacts',
    'pages/06_phone_line/phone_lines.php': '#page_phone_lines',
    'pages/07_ldap/ldap_settings.php': '#page_ldap_settings'
};

window.page_dirty = window.page_dirty || {};
function mark_page_dirty(selector) { window.page_dirty[selector] = true; }
function show_page(page_url) {
    let target_selector = page_map[page_url];

    if (!target_selector || $(target_selector).length === 0) {
        return;
    }

    let target_box = $(target_selector);
    let current_box = $('.page_box:visible').not(target_box);

    function load_target_page() {
        $('.page_box').not(target_box).stop(true, true).hide().addClass('hidden');

        let keep_page = page_url === 'pages/03_floor_edit/floor_editor.php' || page_url === 'pages/04_floor_design/floor_design.php';
        let need_reload = !!window.page_dirty[target_selector];

        if (keep_page && !need_reload && $.trim(target_box.html()) !== '') {
            target_box.stop(true, true).removeClass('hidden').hide().fadeIn(500);
            return;
        }

        let load_url = page_url;
        if (page_url === 'pages/03_floor_edit/floor_editor.php' && window.floor_ui_state && window.floor_ui_state.editor && window.floor_ui_state.editor.floor_id) {
            load_url += '?floor_id=' + encodeURIComponent(window.floor_ui_state.editor.floor_id);
        }
        if (page_url === 'pages/04_floor_design/floor_design.php' && window.floor_ui_state && window.floor_ui_state.design && window.floor_ui_state.design.floor_id) {
            load_url += '?floor_id=' + encodeURIComponent(window.floor_ui_state.design.floor_id);
        }

        target_box
            .stop(true, true)
            .removeClass('hidden')
            .hide()
            .load(load_url, function () {
                window.page_dirty[target_selector] = false;
                target_box.fadeIn(500);
            });
    }

    if (current_box.length > 0) {
        current_box.stop(true, true).fadeOut(150, function () {
            current_box.addClass('hidden');
            load_target_page();
        });
    } else {
        load_target_page();
    }
}

function open_modal(title, url, data) {
    $('#modal_title').text(title);
    $('#modal_content').html('<div class="p-6 text-slate-500">Loading...</div>');
    $('#modal_mask').removeClass('hidden');
    $('#modal_box').removeClass('hidden').addClass('flex');
    let panel = $('#modal_box > div');
    panel.removeClass('max-w-xl max-w-6xl room_modal_panel');
    if (String(title).indexOf('Room Layout') >= 0) {
        panel.addClass('room_modal_panel');
    } else {
        panel.addClass('max-w-xl');
    }
    $('#modal_content').load(url, data || {});
}

function close_modal() {
    $('#modal_mask').addClass('hidden');
    $('#modal_box').addClass('hidden').removeClass('flex');
    $('#modal_content').html('');
}

function show_form_status(form, type, msg) {
    let box = form.find('.form_status');

    if (box.length === 0) {
        form.prepend('<div class="form_status hidden rounded-xl border px-4 py-3 text-sm"></div>');
        box = form.find('.form_status');
    }

    box.removeClass('hidden bg-green-50 text-green-700 border-green-200 bg-red-50 text-red-700 border-red-200 bg-yellow-50 text-yellow-700 border-yellow-200');

    if (type === 'success') {
        box.addClass('bg-green-50 text-green-700 border-green-200');
    } else if (type === 'loading') {
        box.addClass('bg-yellow-50 text-yellow-700 border-yellow-200');
    } else {
        box.addClass('bg-red-50 text-red-700 border-red-200');
    }

    box.text(msg).hide().fadeIn(200);
}


function format_admin_phone(phone, line_code) {
    phone = phone || '';
    line_code = line_code || '';
    if (phone === '') return '';
    return line_code === '' ? phone : phone + ' (' + line_code + ')';
}

function update_contact_card(data) {
    if (!data || !data.ldap_dn) {
        return;
    }

    let card = $('.contact_card').filter(function () {
        return String($(this).data('dn')) === String(data.ldap_dn);
    });

    if (card.length > 0) {
        card.find('.contact_cn').text(data.cn || 'Unnamed');
        card.find('.contact_department').text(data.department || '');
        card.find('.contact_title').text(data.title || '');
        card.find('.contact_phone').text(format_admin_phone(data.telephone_number, data.line_code));
        card.find('.contact_mail').text(data.mail || '');

        card.addClass('ring-2 ring-green-200');
        setTimeout(function () {
            card.removeClass('ring-2 ring-green-200');
        }, 900);
    }

    let row = $('.hidden_contact_row').filter(function () {
        return String($(this).data('dn')) === String(data.ldap_dn);
    });

    if (row.length > 0) {
        row.find('.hidden_cn').text(data.cn || 'Unnamed');
        row.find('.hidden_phone').text(format_admin_phone(data.telephone_number, data.line_code));
        row.find('.hidden_mail').text(data.mail || '');
        row.find('.hidden_department').text(data.department || '');
        row.find('.hidden_title').text(data.title || '');
        row.addClass('bg-green-50');
        setTimeout(function () {
            row.removeClass('bg-green-50');
        }, 900);
    }
}

function set_form_loading(form, is_loading) {
    let btn = form.find('.submit_btn, button[type="submit"]');

    if (is_loading) {
        btn.data('old_text', btn.text());
        btn.prop('disabled', true).addClass('opacity-50 cursor-not-allowed').text('Processing...');
    } else {
        btn.prop('disabled', false).removeClass('opacity-50 cursor-not-allowed').text(btn.data('old_text') || 'Save');
    }
}

$(document).on('click', '.nav_btn', function () {
    $('.nav_btn').removeClass('bg-sky-600 text-white shadow-sm').addClass('bg-white border border-sky-100 text-slate-700');
    $(this).removeClass('bg-white border border-sky-100 text-slate-700').addClass('bg-sky-600 text-white shadow-sm');
    show_page($(this).data('page'));
});

$(document).on('click', '#modal_close, #modal_close_btn, #modal_mask', function () {
    close_modal();
});

$(document).on('submit', '.ajax_form', function (e) {
    e.preventDefault();

    let form = $(this);

    show_form_status(form, 'loading', 'Processing, please wait...');
    set_form_loading(form, true);

    $.ajax({
        url: form.attr('action'),
        method: 'POST',
        data: form.serialize(),
        dataType: 'json',
        success: function (res) {
            if (!res.ok) {
                show_form_status(form, 'error', res.message || 'Operation failed');
                set_form_loading(form, false);
                return;
            }

            show_form_status(form, 'success', res.message || 'Done');

            if (res.data) {
                update_contact_card(res.data);
                if (form.attr('id') === 'object_prop_form' && typeof update_object_label === 'function') {
                    update_object_label(res.data.id, res.data);
                    set_form_loading(form, false);
                    return;
                }
            }

            setTimeout(function () {
                if (form.data('reload')) {
                    show_page(form.data('reload'));
                    close_modal();
                    return;
                }

                close_modal();
            }, 700);
        },
        error: function (xhr) {
            show_form_status(form, 'error', xhr.responseText || 'An error occurred');
            set_form_loading(form, false);
        }
    });
});

$(document).on('click', '.edit_contact_btn', function () {
    open_modal('修改 LDAP 人員資料', 'pages/01_contact/contact_form.php', { ldap_dn: $(this).data('dn') });
});

$(document).on('click', '.seat_card_view', function () {
    open_modal('Seat Data', 'pages/02_floor_view/seat_detail.php', { object_id: $(this).data('id') });
});

$(function () {
    show_page('pages/01_contact/contact_cards.php');
});

// Bind Contact彈Window
$(document).on('click', '.bind_contact_btn', function () {
    open_modal('Bind Contact', 'pages/03_floor_edit/bind_contact_modal.php', { object_id: $(this).data('id') });
});

$(document).on('click', '#bind_contact_search_btn', function () {
    $('#modal_content').load('pages/03_floor_edit/bind_contact_modal.php', {
        object_id: $('#bind_object_id').val(),
        q: $('#bind_contact_q').val()
    });
});

$(document).on('keydown', '#bind_contact_q', function (e) {
    if (e.key === 'Enter') {
        e.preventDefault();
        $('#bind_contact_search_btn').trigger('click');
    }
});

$(document).on('click', '.bind_contact_pick', function () {
    let object_id = $('#bind_object_id').val();
    let ldap_dn = $(this).data('dn') || '';
    let box = $('#bind_contact_status');

    box.removeClass('hidden bg-green-50 text-green-700 border-green-200 bg-red-50 text-red-700 border-red-200')
        .addClass('bg-green-50 text-green-700 border-green-200')
        .text('Processing...')
        .show();

    $.post('pages/03_floor_edit/bind_object_contact.php', {
        id: object_id,
        ldap_dn: ldap_dn
    }, function (res) {
        if (!res.ok) {
            box.removeClass('bg-green-50 text-green-700 border-green-200')
                .addClass('bg-red-50 text-red-700 border-red-200')
                .text(res.message || '綁定失敗');
            return;
        }

        if (typeof update_object_label === 'function') {
            update_object_label(res.data.id, res.data);
        }

        $('#prop_panel').load('pages/03_floor_edit/object_prop.php', { id: object_id });
        close_modal();
    }, 'json').fail(function (xhr) {
        box.removeClass('bg-green-50 text-green-700 border-green-200')
            .addClass('bg-red-50 text-red-700 border-red-200')
            .text(xhr.responseText || '綁定失敗');
    });
});
