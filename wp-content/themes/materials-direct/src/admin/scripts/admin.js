/**
 * Materials Direct — Admin JavaScript
 */




jQuery('#toggle-1').on('click', function(e) {
    e.preventDefault();
    jQuery("#postbox-toggle-1").toggleClass("closed");
    jQuery(".md-calendar-shipments-admin-page__container-1").toggleClass("hide");
    jQuery(".view-1").toggleClass("hide");
});

jQuery('#toggle-2').on('click', function(e) {
    e.preventDefault();
    jQuery("#postbox-toggle-2").toggleClass("closed");
    jQuery(".md-calendar-shipments-admin-page__container-2").toggleClass("hide");
    jQuery(".view-2").toggleClass("hide");
});

jQuery('#toggle-3').on('click', function(e) {
    e.preventDefault();
    jQuery("#postbox-toggle-3").toggleClass("closed");
    jQuery(".md-calendar-shipments-admin-page__container-3").toggleClass("hide");
    jQuery(".view-3").toggleClass("hide");
});

jQuery('#toggle-4').on('click', function(e) {
    e.preventDefault();
    jQuery("#postbox-toggle-4").toggleClass("closed");
    jQuery(".md-calendar-shipments-admin-page__container-4").toggleClass("hide");
    jQuery(".view-4").toggleClass("hide");
});


/*
 * ==========================================
 * CALENDAR V2 - SUPERADMIN MANAGEMENT
 * ==========================================
 */


jQuery(function ($) {

    // Only initialise on the Calendar Superadmin page.
    if (!$('#md-calendar-superadmin-email').length) {
        return;
    }

    const emailInput = $('#md-calendar-superadmin-email');
    const nameInput = $('#md-calendar-superadmin-name');
    const suggestions = $('#md-calendar-superadmin-suggestions');
    const addButton = $('#md-calendar-superadmin-add');
    const message = $('#md-calendar-superadmin-message');

    let selectedUserId = null;
    let searchRequest = null;
    let searchTimer = null;

    /*
     * Display a message.
     */
    function showMessage(text, type) {

        message
            .removeClass('success error')
            .addClass(type)
            .text(text);

    }


    /*
     * Clear the selected user.
     */
    function clearSelection() {

        selectedUserId = null;

        nameInput.val('');

        addButton.prop('disabled', true);

    }


    /*
     * Search users after four characters.
     */
    emailInput.on('keyup', function () {

        const term = $.trim(emailInput.val());

        clearSelection();

        suggestions.empty();

        message.empty();

        clearTimeout(searchTimer);

        if (term.length < 4) {
            return;
        }

        searchTimer = setTimeout(function () {

            if (searchRequest) {
                searchRequest.abort();
            }

            searchRequest = $.ajax({

                url: mdCalendarSuperadmin.ajax_url,

                type: 'POST',

                data: {
                    action: 'md_calendar_superadmin_search',
                    nonce: mdCalendarSuperadmin.nonce,
                    term: term
                },

                success: function (response) {

                    if (!response.success) {
                        return;
                    }

                    suggestions.empty();

                    if (!response.data.length) {

                        suggestions.append(
                            $('<div>')
                                .addClass('md-calendar-superadmin-no-results')
                                .text('No matching users found.')
                        );

                        return;

                    }

                    response.data.forEach(function (user) {

                        const item = $('<div>')
                            .addClass('md-calendar-superadmin-suggestion')
                            .text(user.email)
                            .data('user', user);

                        suggestions.append(item);

                    });

                }

            });

        }, 250);

    });


    /*
     * Select a user from the dropdown.
     */
    suggestions.on('click', '.md-calendar-superadmin-suggestion', function () {

        const user = $(this).data('user');

        selectedUserId = user.id;

        emailInput.val(user.email);

        nameInput.val(user.name);

        suggestions.empty();

        addButton.prop('disabled', false);

    });


    /*
     * Hide suggestions when clicking outside.
     */
    $(document).on('click', function (event) {

        if (
            !$(event.target).closest(
                '#md-calendar-superadmin-email, #md-calendar-superadmin-suggestions'
            ).length
        ) {

            suggestions.empty();

        }

    });


    /*
     * Add a selected user.
     */
    addButton.on('click', function () {

        if (!selectedUserId) {
            return;
        }

        addButton.prop('disabled', true);

        $.ajax({

            url: mdCalendarSuperadmin.ajax_url,

            type: 'POST',

            data: {
                action: 'md_calendar_superadmin_add',
                nonce: mdCalendarSuperadmin.nonce,
                user_id: selectedUserId
            },

            success: function (response) {

                if (!response.success) {

                    showMessage(response.data, 'error');

                    addButton.prop('disabled', false);

                    return;

                }

                const user = response.data;

                const row = $('<div>')
                    .addClass(
                        'md-calendar-shipments-admin-page__options-list-grey md-calendar-superadmin-row'
                    );

                const userName = $('<p>')
                    .addClass(
                        'md-calendar-shipments-admin-page__options-list-text'
                    )
                    .text(user.name);

                const userEmail = $('<a>')
                    .addClass(
                        'md-calendar-shipments-admin-page__options-list-text'
                    )
                    .attr('href', 'mailto:' + user.email)
                    .text(user.email);

                const deleteIcon = $('<i>')
                    .addClass(
                        'fa-solid fa-trash md-calendar-shipments-admin-page__message-submitted-icon md-calendar-superadmin-delete'
                    )
                    .attr('data-user-id', user.id)
                    .attr('title', 'Remove Superadmin');

                row.append(userName, userEmail, deleteIcon);

                $('.md-calendar-superadmin-row').last().after(row);

                // If the list was initially empty.
                if (!$('.md-calendar-superadmin-row').length) {

                    $('.md-calendar-shipments-admin-page__options-list-white')
                        .after(row);

                }

                showMessage('Superadmin added successfully.', 'success');

                emailInput.val('');

                nameInput.val('');

                selectedUserId = null;

                suggestions.empty();

            },

            error: function () {

                showMessage(
                    'An error occurred while adding the Superadmin.',
                    'error'
                );

                addButton.prop('disabled', false);

            }

        });

    });


    /*
     * Delete a Superadmin.
     */
    $(document).on(
        'click',
        '.md-calendar-superadmin-delete',
        function () {

            const icon = $(this);

            const userId = icon.data('user-id');

            if (!confirm('Are you sure you want to remove this Superadmin?')) {
                return;
            }

            icon.css('pointer-events', 'none');

            $.ajax({

                url: mdCalendarSuperadmin.ajax_url,

                type: 'POST',

                data: {
                    action: 'md_calendar_superadmin_delete',
                    nonce: mdCalendarSuperadmin.nonce,
                    user_id: userId
                },

                success: function (response) {

                    if (!response.success) {

                        showMessage(response.data, 'error');

                        icon.css('pointer-events', '');

                        return;

                    }

                    icon.closest('.md-calendar-superadmin-row').remove();

                    showMessage('Superadmin removed successfully.', 'success');

                },

                error: function () {

                    showMessage(
                        'An error occurred while removing the Superadmin.',
                        'error'
                    );

                    icon.css('pointer-events', '');

                }

            });

        }
    );


});


/*
 * ==========================================
 * CALENDAR V2 - OPERATOR MANAGEMENT
 * ==========================================
 */


/*
 * Calendar V2 - Operator Management
 */
(function ($) {

    const section = $('#md-calendar-operator-section');

    if (!section.length || typeof mdCalendarOperator === 'undefined') {
        return;
    }

    const nameInput = $('#md-calendar-operator-name');
    const emailInput = $('#md-calendar-operator-email');
    const suggestions = $('#md-calendar-operator-suggestions');
    const addButton = $('#md-calendar-operator-add');
    const operatorList = $('#md-calendar-operator-list');
    const message = $('#md-calendar-operator-message');

    let selectedUserId = null;
    let searchRequest = null;

    function showMessage(text, type) {
        message
            .text(text)
            .removeClass('md-calendar-operator-success md-calendar-operator-error')
            .addClass(
                type === 'success'
                    ? 'md-calendar-operator-success'
                    : 'md-calendar-operator-error'
            );
    }

    function clearSelection() {
        selectedUserId = null;
        nameInput.val('');
    }

    /*
     * Search by email after 4 characters.
     */
    emailInput.on('input', function () {

        const term = $(this).val().trim();

        clearSelection();
        suggestions.empty();

        if (searchRequest) {
            searchRequest.abort();
        }

        if (term.length < 4) {
            return;
        }

        searchRequest = $.ajax({
            url: mdCalendarOperator.ajax_url,
            type: 'POST',
            data: {
                action: 'md_calendar_operator_search',
                nonce: mdCalendarOperator.nonce,
                term: term
            },

            success: function (response) {

                suggestions.empty();

                if (emailInput.val().trim() !== term) {
                    return;
                }

                if (!response.success || !response.data.length) {
                    return;
                }

                response.data.forEach(function (user) {

                    const item = $('<div>')
                        .addClass('md-calendar-operator-suggestion')
                        .text(user.email);

                    item.on('click', function () {
                        selectedUserId = user.id;
                        nameInput.val(user.name);
                        emailInput.val(user.email);
                        suggestions.empty();
                    });

                    suggestions.append(item);
                });
            },

            error: function (xhr, status) {
                if (status !== 'abort') {
                    showMessage('An error occurred while searching users.', 'error');
                }
            }
        });
    });

    /*
     * Add Operator.
     */
    addButton.on('click', function () {

        if (!selectedUserId) {
            showMessage('Please select a user from the email search results.', 'error');
            return;
        }

        addButton.prop('disabled', true);

        $.ajax({
            url: mdCalendarOperator.ajax_url,
            type: 'POST',
            data: {
                action: 'md_calendar_operator_add',
                nonce: mdCalendarOperator.nonce,
                user_id: selectedUserId
            },

            success: function (response) {

                addButton.prop('disabled', false);

                if (!response.success) {
                    showMessage(response.data, 'error');
                    return;
                }

                const user = response.data;

                const row = $('<tr>')
                    .addClass('md-calendar-operator-row');

                const nameCell = $('<td>').text(user.name);

                const emailLink = $('<a>')
                    .attr('href', 'mailto:' + user.email)
                    .text(user.email);

                const emailCell = $('<td>').append(emailLink);

                const deleteButton = $('<button>')
                    .attr({
                        type: 'button',
                        title: 'Remove Operator',
                        'aria-label': 'Remove Operator'
                    })
                    .addClass('md-calendar-operator-delete')
                    .attr('data-user-id', user.id);

                const deleteIcon = $('<i>')
                    .addClass(
                        'fa-solid fa-trash md-calendar-shipments-admin-page__message-submitted-icon'
                    );

                deleteButton.append(deleteIcon);

                const deleteCell = $('<td>').append(deleteButton);

                row.append(nameCell, emailCell, deleteCell);

                operatorList.find('.md-calendar-operator-no-data').remove();

                operatorList.append(row);

                emailInput.val('');
                clearSelection();
                suggestions.empty();

                showMessage('Operator added successfully.', 'success');
            },

            error: function () {
                addButton.prop('disabled', false);
                showMessage('An error occurred while adding the Operator.', 'error');
            }
        });
    });

    /*
     * Delete Operator.
     */
    section.on('click', '.md-calendar-operator-delete', function () {

        const button = $(this);
        const userId = button.attr('data-user-id');

        if (!confirm('Are you sure you want to remove this Operator?')) {
            return;
        }

        button.prop('disabled', true);

        $.ajax({
            url: mdCalendarOperator.ajax_url,
            type: 'POST',
            data: {
                action: 'md_calendar_operator_delete',
                nonce: mdCalendarOperator.nonce,
                user_id: userId
            },

            success: function (response) {

                if (!response.success) {
                    showMessage(response.data, 'error');
                    button.prop('disabled', false);
                    return;
                }

                button.closest('.md-calendar-operator-row').remove();

                // If no Operators remain, display the No Data row.
                if (!operatorList.find('.md-calendar-operator-row').length) {

                    const noDataRow = $('<tr>')
                        .addClass('md-calendar-operator-no-data');

                    noDataRow.append(
                        $('<td>').text('No Data'),
                        $('<td>').text('No Data'),
                        $('<td>')
                    );

                    operatorList.append(noDataRow);
                }

                showMessage('Operator removed successfully.', 'success');
            },

            error: function () {
                showMessage('An error occurred while removing the Operator.', 'error');
                button.prop('disabled', false);
            }
        });
    });

})(jQuery);



/*
 * ==========================================
 * CALENDAR V2 - MACHINE MANAGEMENT
 * ==========================================
 */

jQuery(function ($) {

    const section = $('#md-calendar-machine-section');

    if (!section.length || typeof mdCalendarMachine === 'undefined') {
        return;
    }

    const machineName = $('#md-calendar-machine-name');
    const serialNumber = $('#md-calendar-machine-serial');
    const lastService = $('#md-calendar-machine-last-service');
    const nextService = $('#md-calendar-machine-next-service');
    const serviceEmail = $('#md-calendar-machine-email');

    const addButton = $('#md-calendar-machine-add');
    const machineList = $('#md-calendar-machine-list');
    const message = $('#md-calendar-machine-message');

    function showMessage(text, type) {

        message
            .text(text)
            .removeClass('md-calendar-machine-success md-calendar-machine-error')
            .addClass(
                type === 'success'
                    ? 'md-calendar-machine-success'
                    : 'md-calendar-machine-error'
            );
    }

    /*
     * Format YYYY-MM-DD as 10th November 2026.
     */
    function formatDate(dateString) {

        const parts = dateString.split('-');

        if (parts.length !== 3) {
            return dateString;
        }

        const year = Number(parts[0]);
        const month = Number(parts[1]);
        const day = Number(parts[2]);

        const suffix =
            day % 100 >= 11 && day % 100 <= 13
                ? 'th'
                : day % 10 === 1
                    ? 'st'
                    : day % 10 === 2
                        ? 'nd'
                        : day % 10 === 3
                            ? 'rd'
                            : 'th';

        const monthNames = [
            'January', 'February', 'March', 'April',
            'May', 'June', 'July', 'August',
            'September', 'October', 'November', 'December'
        ];

        return day + suffix + ' ' + monthNames[month - 1] + ' ' + year;
    }

    /*
     * Clear machine input fields.
     */
    function clearInputs() {

        machineName.val('');
        serialNumber.val('');
        lastService.val('');
        nextService.val('');
        serviceEmail.val('');
    }

    /*
     * Add a machine.
     */
    addButton.on('click', function () {

        const data = {
            action: 'md_calendar_machine_add',
            nonce: mdCalendarMachine.nonce,
            machine_name: machineName.val().trim(),
            serial_number: serialNumber.val().trim(),
            last_service_date: lastService.val(),
            next_service_date: nextService.val(),
            service_company_email: serviceEmail.val().trim()
        };

        if (
            !data.machine_name ||
            !data.serial_number ||
            !data.last_service_date ||
            !data.next_service_date ||
            !data.service_company_email
        ) {
            showMessage('Please complete all machine fields.', 'error');
            return;
        }

        addButton.prop('disabled', true);

        $.ajax({

            url: mdCalendarMachine.ajax_url,
            type: 'POST',
            data: data,

            success: function (response) {

                addButton.prop('disabled', false);

                if (!response.success) {
                    showMessage(response.data, 'error');
                    return;
                }

                const machine = response.data;

                const row = $('<tr>')
                    .addClass('md-calendar-machine-row')
                    .attr({
                    'data-machine-id': machine.id,
                    'data-machine-name': machine.machine_name,
                    'data-serial-number': machine.serial_number,
                    'data-last-service': machine.last_service_date,
                    'data-next-service': machine.next_service_date,
                    'data-service-email': machine.service_company_email
                });

                row.append(
                    $('<td>').text(machine.machine_name),
                    $('<td>').text(machine.serial_number),
                    $('<td>').text(formatDate(machine.last_service_date)),
                    $('<td>').text(formatDate(machine.next_service_date)),
                    $('<td>').text('-'),
                    $('<td>').append(
                        $('<a>')
                            .attr('href', 'mailto:' + machine.service_company_email)
                            .text(machine.service_company_email)
                    )
                );

                const editButton = $('<button>')
                    .attr({
                        type: 'button',
                        title: 'Edit Machine',
                        'data-machine-id': machine.id,
                    })
                    .addClass('md-calendar-machine-edit')
                    .append(
                        $('<i>').addClass(
                            'fa-solid fa-pencil md-calendar-shipments-admin-page__message-submitted-icon'
                        )
                    );

                const deleteButton = $('<button>')
                    .attr({
                        type: 'button',
                        title: 'Delete Machine',
                        'data-machine-id': machine.id,
                        disabled: true
                    })
                    .addClass('md-calendar-machine-delete')
                    .append(
                        $('<i>').addClass(
                            'fa-solid fa-trash md-calendar-shipments-admin-page__message-submitted-icon'
                        )
                    );

                row.append(
                    $('<td>').append(editButton),
                    $('<td>').append(deleteButton)
                );

                // Remove the No Data placeholder.
                machineList.find('.md-calendar-machine-no-data').remove();

                // Display the newly saved machine.
                machineList.append(row);

                clearInputs();

                showMessage('Machine added successfully.', 'success');
            },

            error: function () {

                addButton.prop('disabled', false);

                showMessage(
                    'An error occurred while adding the machine.',
                    'error'
                );
            }

        });

    }); // end add machine click handler






    /*
 * ==========================================
 * CALENDAR V2 - EDIT EXISTING MACHINES
 * ==========================================
 */

let editingMachineId = null;

/*
 * Build an editable input.
 */
function createEditInput(type, value, fieldName) {

    return $('<input>')
        .attr({
            type: type,
            'data-field': fieldName
        })
        .addClass('md-calendar-machine-edit-input')
        .val(value);
}

/*
 * Restore a machine row to its normal display.
 */
function restoreMachineRow(row) {

    const machine = {
        id: row.attr('data-machine-id'),
        machine_name: row.attr('data-machine-name'),
        serial_number: row.attr('data-serial-number'),
        last_service_date: row.attr('data-last-service'),
        next_service_date: row.attr('data-next-service'),
        service_company_email: row.attr('data-service-email')
    };

    const cells = row.children('td');

    cells.eq(0).text(machine.machine_name);
    cells.eq(1).text(machine.serial_number);
    cells.eq(2).text(formatDate(machine.last_service_date));
    cells.eq(3).text(formatDate(machine.next_service_date));

    // Leave the service status column unchanged.
    cells.eq(5).empty().append(
        $('<a>')
            .attr('href', 'mailto:' + machine.service_company_email)
            .text(machine.service_company_email)
    );

    cells.eq(6).empty().append(
        $('<button>')
            .attr({
                type: 'button',
                title: 'Edit Machine',
                'data-machine-id': machine.id
            })
            .addClass('md-calendar-machine-edit')
            .append(
                $('<i>').addClass(
                    'fa-solid fa-pencil md-calendar-shipments-admin-page__message-submitted-icon'
                )
            )
    );

    cells.eq(7).empty().append(
        $('<button>')
            .attr({
                type: 'button',
                title: 'Delete Machine',
                'data-machine-id': machine.id,
                disabled: true
            })
            .addClass('md-calendar-machine-delete')
            .append(
                $('<i>').addClass(
                    'fa-solid fa-trash md-calendar-shipments-admin-page__message-submitted-icon'
                )
            )
    );

    row.removeClass('md-calendar-machine-editing');

    editingMachineId = null;
}

/*
 * Open inline editing.
 */
section.on('click', '.md-calendar-machine-edit', function () {

    if (editingMachineId !== null) {
        showMessage(
            'Please save or cancel the current machine before editing another.',
            'error'
        );
        return;
    }

    const row = $(this).closest('.md-calendar-machine-row');
    const cells = row.children('td');

    editingMachineId = row.attr('data-machine-id');

    const fields = [
        ['text', 'machine_name', 'data-machine-name'],
        ['text', 'serial_number', 'data-serial-number'],
        ['date', 'last_service_date', 'data-last-service'],
        ['date', 'next_service_date', 'data-next-service']
    ];

    fields.forEach(function (field, index) {

        const input = createEditInput(
            field[0],
            row.attr(field[2]),
            field[1]
        );

        cells.eq(index).empty().append(input);
    });

    cells.eq(5).empty().append(
        createEditInput(
            'email',
            row.attr('data-service-email'),
            'service_company_email'
        )
    );

    const saveButton = $('<button>')
        .attr('type', 'button')
        .addClass('md-calendar-machine-save')
        .text('Save');

    const cancelButton = $('<button>')
        .attr('type', 'button')
        .addClass('md-calendar-machine-cancel')
        .text('Cancel');

    cells.eq(6).empty().append(saveButton);
    cells.eq(7).empty().append(cancelButton);

    row.addClass('md-calendar-machine-editing');

    message.empty();
});

/*
 * Cancel editing.
 */
section.on('click', '.md-calendar-machine-cancel', function () {

    const row = $(this).closest('.md-calendar-machine-row');

    restoreMachineRow(row);

    message.empty();
});

/*
 * Save edited machine.
 */
section.on('click', '.md-calendar-machine-save', function () {

    const button = $(this);
    const row = button.closest('.md-calendar-machine-row');

    const getField = function (name) {
        return row.find('[data-field="' + name + '"]').val().trim();
    };

    const data = {
        action: 'md_calendar_machine_edit',
        nonce: mdCalendarMachine.nonce,
        machine_id: row.attr('data-machine-id'),
        machine_name: getField('machine_name'),
        serial_number: getField('serial_number'),
        last_service_date: getField('last_service_date'),
        next_service_date: getField('next_service_date'),
        service_company_email: getField('service_company_email')
    };

    if (
        !data.machine_name ||
        !data.serial_number ||
        !data.last_service_date ||
        !data.next_service_date ||
        !data.service_company_email
    ) {
        showMessage('Please complete all machine fields.', 'error');
        return;
    }

    button.prop('disabled', true);

    $.ajax({

        url: mdCalendarMachine.ajax_url,
        type: 'POST',
        data: data,

        success: function (response) {

            button.prop('disabled', false);

            if (!response.success) {
                showMessage(response.data, 'error');
                return;
            }

            const machine = response.data;

            // Update the stored row values.
            row.attr({
                'data-machine-name': machine.machine_name,
                'data-serial-number': machine.serial_number,
                'data-last-service': machine.last_service_date,
                'data-next-service': machine.next_service_date,
                'data-service-email': machine.service_company_email
            });

            restoreMachineRow(row);

            showMessage('Machine updated successfully.', 'success');
        },

        error: function () {

            button.prop('disabled', false);

            showMessage(
                'An error occurred while updating the machine.',
                'error'
            );
        }

    });
});




    

});