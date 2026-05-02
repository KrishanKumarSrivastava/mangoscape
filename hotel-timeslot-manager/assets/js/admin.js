jQuery(document).ready(function($) {
    const ajaxUrl = htmAdmin.ajaxUrl;
    const nonce = htmAdmin.nonce;
    const strings = htmAdmin.strings;

    // Load timeslots on page load
    loadTimeslots();

    // Save timeslot form submission
    $('#htm-timeslot-form').on('submit', function(e) {
        e.preventDefault();
        saveTimeslot();
    });

    // Reset form button
    $('#reset-form').on('click', function() {
        $('#htm-timeslot-form')[0].reset();
        $('#timeslot-id').val('');
    });

    // Apply filters
    $('#apply-filters').on('click', function() {
        loadTimeslots();
    });

    // Save timeslot function
    function saveTimeslot() {
        const id = $('#timeslot-id').val();
        const formData = {
            action: 'save_timeslot',
            nonce: nonce,
            id: id,
            property_id: $('#property_id').val(),
            guest_name: $('#guest_name').val(),
            guest_email: $('#guest_email').val(),
            guest_phone: $('#guest_phone').val(),
            check_in_date: $('#check_in_date').val(),
            check_in_time: $('#check_in_time').val(),
            check_out_date: $('#check_out_date').val(),
            check_out_time: $('#check_out_time').val(),
            status: $('#status').val(),
            notes: $('#notes').val()
        };

        $.ajax({
            url: ajaxUrl,
            type: 'POST',
            data: formData,
            beforeSend: function() {
                $('button[type="submit"]').text(strings.saving).prop('disabled', true);
            },
            success: function(response) {
                if (response.success) {
                    showMessage(strings.saved, 'success');
                    $('#htm-timeslot-form')[0].reset();
                    $('#timeslot-id').val('');
                    loadTimeslots();
                } else {
                    showMessage(response.data || strings.error, 'error');
                }
            },
            error: function() {
                showMessage(strings.error, 'error');
            },
            complete: function() {
                $('button[type="submit"]').text('Save Timeslot').prop('disabled', false);
            }
        });
    }

    // Load timeslots function
    function loadTimeslots() {
        const propertyId = $('#filter-property').val();
        const status = $('#filter-status').val();

        const data = {
            action: 'get_timeslots',
            nonce: nonce,
            property_id: propertyId,
            status: status,
            limit: 100
        };

        $.ajax({
            url: ajaxUrl,
            type: 'POST',
            data: data,
            success: function(response) {
                if (response.success) {
                    renderTimeslots(response.data);
                }
            }
        });
    }

    // Render timeslots table
    function renderTimeslots(timeslots) {
        const tbody = $('#timeslots-body');
        tbody.empty();

        if (!timeslots || timeslots.length === 0) {
            tbody.html('<tr><td colspan="7" style="text-align:center;">No timeslots found</td></tr>');
            return;
        }

        timeslots.forEach(function(slot) {
            const statusClass = 'htm-status-' + slot.status;
            const row = `
                <tr>
                    <td><strong>${escapeHtml(slot.guest_name)}</strong></td>
                    <td>${slot.property_id}</td>
                    <td>${slot.check_in_date} <br><small>${slot.check_in_time}</small></td>
                    <td>${slot.check_out_date} <br><small>${slot.check_out_time}</small></td>
                    <td><span class="htm-status-badge ${statusClass}">${slot.status}</span></td>
                    <td>
                        ${slot.guest_email ? '<small>' + escapeHtml(slot.guest_email) + '</small><br>' : ''}
                        ${slot.guest_phone ? '<small>' + escapeHtml(slot.guest_phone) + '</small>' : ''}
                    </td>
                    <td>
                        <button class="button htm-action-btn htm-edit-btn" onclick="editTimeslot(${slot.id})">Edit</button>
                        <button class="button htm-action-btn htm-delete-btn" onclick="deleteTimeslot(${slot.id})">Delete</button>
                    </td>
                </tr>
            `;
            tbody.append(row);
        });
    }

    // Make functions globally accessible
    window.editTimeslot = function(id) {
        const timeslots = currentTimeslots;
        const slot = timeslots.find(s => s.id == id);
        if (slot) {
            $('#timeslot-id').val(slot.id);
            $('#property_id').val(slot.property_id);
            $('#guest_name').val(slot.guest_name);
            $('#guest_email').val(slot.guest_email);
            $('#guest_phone').val(slot.guest_phone);
            $('#check_in_date').val(slot.check_in_date);
            $('#check_in_time').val(slot.check_in_time);
            $('#check_out_date').val(slot.check_out_date);
            $('#check_out_time').val(slot.check_out_time);
            $('#status').val(slot.status);
            $('#notes').val(slot.notes);
            $('html, body').animate({ scrollTop: 0 }, 'slow');
        }
    };

    window.deleteTimeslot = function(id) {
        if (!confirm(strings.confirmDelete)) {
            return;
        }

        $.ajax({
            url: ajaxUrl,
            type: 'POST',
            data: {
                action: 'delete_timeslot',
                nonce: nonce,
                id: id
            },
            success: function(response) {
                if (response.success) {
                    showMessage('Timeslot deleted successfully!', 'success');
                    loadTimeslots();
                } else {
                    showMessage(response.data || strings.error, 'error');
                }
            },
            error: function() {
                showMessage(strings.error, 'error');
            }
        });
    };

    // Store current timeslots for edit function
    let currentTimeslots = [];
    const originalRenderTimeslots = renderTimeslots;
    function renderTimeslots(timeslots) {
        currentTimeslots = timeslots;
        originalRenderTimeslots(timeslots);
    }

    // Show message function
    function showMessage(message, type) {
        const messageDiv = $('<div class="htm-message ' + type + '" style="display:block;" role="alert">' + message + '</div>');
        $('.wrap').prepend(messageDiv);
        setTimeout(function() {
            messageDiv.fadeOut(function() {
                messageDiv.remove();
            });
        }, 3000);
    }

    // Escape HTML function
    function escapeHtml(text) {
        const map = {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        };
        return text.replace(/[&<>"']/g, m => map[m]);
    }
});
