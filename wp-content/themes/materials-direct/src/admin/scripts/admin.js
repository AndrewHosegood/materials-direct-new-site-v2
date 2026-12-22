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

jQuery('#toggle-5').on('click', function(e) {
    e.preventDefault();
    jQuery("#postbox-toggle-5").toggleClass("closed");
    jQuery(".md-calendar-shipments-admin-page__container-5").toggleClass("hide");
    jQuery(".view-5").toggleClass("hide");
});

jQuery('#toggle-6').on('click', function(e) {
    e.preventDefault();
    jQuery("#postbox-toggle-6").toggleClass("closed");
    jQuery(".md-calendar-shipments-admin-page__container-6").toggleClass("hide");
    jQuery(".view-6").toggleClass("hide");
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

    // Ensure the required AJAX configuration is available.
    if (
        typeof mdCalendarSuperadmin === 'undefined' ||
        !mdCalendarSuperadmin ||
        !mdCalendarSuperadmin.ajax_url ||
        !mdCalendarSuperadmin.nonce
    ) {
        console.error(
            'Calendar Superadmin AJAX configuration is missing.'
        );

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
    function getAjaxErrorMessage(xhr, fallback) {
        if (xhr && xhr.responseJSON &&
            typeof xhr.responseJSON.data === 'string' &&
            xhr.responseJSON.data.trim()) {
            return xhr.responseJSON.data;
        }
        if (xhr && xhr.status === 403 && String(xhr.responseText).trim() === '-1') {
            return 'Security check failed. Please refresh the page and try again.';
        }
        return fallback;
    }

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
    let adding = false;
    let searchGeneration = 0;
    function cancelSearch() {
        searchGeneration++;
        clearTimeout(searchTimer);
        if (searchRequest) {
            searchRequest.abort();
            searchRequest = null;
        }
    }

    emailInput.on('input', function () {
        if (adding) return;
        cancelSearch();
        clearSelection();
        suggestions.empty();
        message.empty();
        const term = $.trim(emailInput.val());
        if (term.length < 4) return;
        const generation = searchGeneration;
        searchTimer = setTimeout(function () {
            searchRequest = $.ajax({
                url: mdCalendarSuperadmin.ajax_url,
                type: 'POST',
                data: {
                    action: 'md_calendar_superadmin_search',
                    nonce: mdCalendarSuperadmin.nonce,
                    term: term
                },
                success: function (response) {
                    if (generation !== searchGeneration || adding) return;
                    if (!response.success) {
                        showMessage(response.data, 'error');
                        return;
                    }
                    suggestions.empty();
                    if (!response.data.length) {
                        suggestions.append($('<div>').addClass('md-calendar-superadmin-no-results').text('No matching users found.'));
                        return;
                    }
                    response.data.forEach(function (user) {
                        const item = $('<div>')
                            .addClass('md-calendar-superadmin-suggestion')
                            .text(user.email);
                        item.on('click', function () {
                            if (adding || generation !== searchGeneration) return;
                            cancelSearch();
                            selectedUserId = user.id;
                            emailInput.val(user.email);
                            nameInput.val(user.name);
                            suggestions.empty();
                            addButton.prop('disabled', false);
                        });
                        suggestions.append(item);
                    });
                },
                error: function (xhr, status) {
                    if (status === 'abort' || generation !== searchGeneration) return;
                    showMessage(getAjaxErrorMessage(xhr, 'An error occurred while searching users.'), 'error');
                }
            });
        }, 250);
    });

    $(document).on('click', function (event) {
        if (!$(event.target).closest('#md-calendar-superadmin-email, #md-calendar-superadmin-suggestions').length) {
            cancelSearch();
            suggestions.empty();
        }
    });

    /*
     * Add a selected user.
     */
    addButton.on('click', function () {

        if (adding) return;

        if (!selectedUserId) {
            return;
        }

        adding = true;
        cancelSearch();
        suggestions.empty();
        emailInput.prop('disabled', true);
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

                if (user.email.toLowerCase() === 'andrewh@materials-direct.com') {
                    deleteIcon.removeClass('fa-trash md-calendar-superadmin-delete')
                        .addClass('fa-lock md-calendar-superadmin-protected')
                        .removeAttr('data-user-id')
                        .attr('title', 'Protected developer account - cannot be removed')
                        .attr('aria-label', 'Protected developer account');
                }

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

            error: function (xhr) {

                showMessage(
                    getAjaxErrorMessage(xhr, 'An error occurred while adding the Superadmin.'),
                    'error'
                );



            },
            complete: function () {
                adding = false;
                emailInput.prop('disabled', false);
                addButton.prop('disabled', !selectedUserId);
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

                error: function (xhr) {

                    showMessage(
                        getAjaxErrorMessage(xhr, 'An error occurred while removing the Superadmin.'),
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

    // Only initialise where the Operator interface exists.
    if (!section.length) {
        return;
    }

    // Ensure the required AJAX configuration is available.
    if (
        typeof mdCalendarOperator === 'undefined' ||
        !mdCalendarOperator ||
        !mdCalendarOperator.ajax_url ||
        !mdCalendarOperator.nonce
    ) {
        console.error(
            'Calendar Operator AJAX configuration is missing.'
        );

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

    function getAjaxErrorMessage(xhr, fallback) {
        if (xhr && xhr.responseJSON &&
            typeof xhr.responseJSON.data === 'string' &&
            xhr.responseJSON.data.trim()) {
            return xhr.responseJSON.data;
        }
        if (xhr && xhr.status === 403 && String(xhr.responseText).trim() === '-1') {
            return 'Security check failed. Please refresh the page and try again.';
        }
        return fallback;
    }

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
    let adding = false;
    let searchGeneration = 0;
    let searchTimer = null;
    function cancelSearch() {
        searchGeneration++;
        clearTimeout(searchTimer);
        if (searchRequest) {
            searchRequest.abort();
            searchRequest = null;
        }
    }

    emailInput.on('input', function () {
        if (adding) return;
        cancelSearch();
        clearSelection();
        suggestions.empty();
        message.empty();
        const term = $.trim(emailInput.val());
        if (term.length < 4) return;
        const generation = searchGeneration;
        searchTimer = setTimeout(function () {
            searchRequest = $.ajax({
                url: mdCalendarOperator.ajax_url,
                type: 'POST',
                data: {
                    action: 'md_calendar_operator_search',
                    nonce: mdCalendarOperator.nonce,
                    term: term
                },
                success: function (response) {
                    if (generation !== searchGeneration || adding) return;
                    if (!response.success) {
                        showMessage(response.data, 'error');
                        return;
                    }
                    suggestions.empty();
                    
                    response.data.forEach(function (user) {
                        const item = $('<div>')
                            .addClass('md-calendar-operator-suggestion')
                            .text(user.email);
                        item.on('click', function () {
                            if (adding || generation !== searchGeneration) return;
                            cancelSearch();
                            selectedUserId = user.id;
                            emailInput.val(user.email);
                            nameInput.val(user.name);
                            suggestions.empty();
                            addButton.prop('disabled', false);
                        });
                        suggestions.append(item);
                    });
                },
                error: function (xhr, status) {
                    if (status === 'abort' || generation !== searchGeneration) return;
                    showMessage(getAjaxErrorMessage(xhr, 'An error occurred while searching users.'), 'error');
                }
            });
        }, 250);
    });

    /*
     * Add Operator.
     */
    addButton.on('click', function () {

        if (adding) return;

        if (!selectedUserId) {
            showMessage('Please select a user from the email search results.', 'error');
            return;
        }

        adding = true;
        cancelSearch();
        suggestions.empty();
        emailInput.prop('disabled', true);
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

            error: function (xhr) {

                showMessage(getAjaxErrorMessage(xhr, 'An error occurred while adding the Operator.'), 'error');
            },
            complete: function () {
                adding = false;
                emailInput.prop('disabled', false);
                addButton.prop('disabled', false);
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

            error: function (xhr) {
                showMessage(getAjaxErrorMessage(xhr, 'An error occurred while removing the Operator.'), 'error');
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

    // Only initialise where the Machine interface exists.
    if (!section.length) {
        return;
    }

    // Ensure the required AJAX configuration is available.
    if (
        typeof mdCalendarMachine === 'undefined' ||
        !mdCalendarMachine ||
        !mdCalendarMachine.ajax_url ||
        !mdCalendarMachine.nonce
    ) {
        console.error(
            'Calendar Machine AJAX configuration is missing.'
        );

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

    let mutationPending = false;

    function getAjaxErrorMessage(xhr, fallback) {
        if (xhr && xhr.responseJSON &&
            typeof xhr.responseJSON.data === 'string' &&
            xhr.responseJSON.data.trim()) {
            return xhr.responseJSON.data;
        }
        if (xhr && xhr.status === 403 && String(xhr.responseText).trim() === '-1') {
            return 'Security check failed. Please refresh the page and try again.';
        }
        return fallback;
    }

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
    * Render the Next Service Message with Font Awesome icons.
    */
    function renderMachineServiceStatus(cell, serviceStatus) {

        const allowedStatuses = [
            'normal',
            'soon',
            'today',
            'overdue',
            'invalid'
        ];

        const status = allowedStatuses.includes(serviceStatus.status)
            ? serviceStatus.status
            : 'normal';

        const span = $('<span>')
            .addClass(
                'md-calendar-machine-status md-calendar-machine-status--' + status
            );

        // Add Font Awesome icon based on service status.
        if (status === 'overdue' || status === 'invalid') {

            span.append(
                $('<i>').addClass('fa-solid fa-circle-xmark')
            );

        } else if (status === 'soon' || status === 'today') {

            span.append(
                $('<i>').addClass('fa-solid fa-circle-info')
            );

        }

        span.append(
            document.createTextNode(serviceStatus.message)
        );

        cell.empty().append(span);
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
        if (mutationPending) return;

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

        mutationPending = true;
        const inputs = machineName.add(serialNumber).add(lastService).add(nextService).add(serviceEmail);
        inputs.prop('disabled', true);
        addButton.prop('disabled', true);

        $.ajax({

            url: mdCalendarMachine.ajax_url,
            type: 'POST',
            data: data,

            success: function (response) {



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
                    $('<td>').each(function () {
                        renderMachineServiceStatus(
                            $(this),
                            machine.service_status
                        );
                    }),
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
                        'data-machine-id': machine.id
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

            error: function (xhr) {



                showMessage(
                    getAjaxErrorMessage(xhr, 'An error occurred while adding the machine.'),
                    'error'
                );
            },

            complete: function () {
                mutationPending = false;
                inputs.prop('disabled', false);
                addButton.prop('disabled', false);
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
                'data-machine-id': machine.id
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

    if (mutationPending) return;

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

    if (mutationPending) return;

    const row = $(this).closest('.md-calendar-machine-row');

    restoreMachineRow(row);

    message.empty();
});

/*
 * Save edited machine.
 */
section.on('click', '.md-calendar-machine-save', function () {

    if (mutationPending) return;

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

    mutationPending = true;
    const controls = row.find('button, input');
    controls.prop('disabled', true);
    addButton.prop('disabled', true);

    $.ajax({

        url: mdCalendarMachine.ajax_url,
        type: 'POST',
        data: data,

        success: function (response) {



            if (!response.success) {
                showMessage(response.data, 'error');
                return;
            }

            const machine = response.data;

            renderMachineServiceStatus(
                row.children('td').eq(4),
                machine.service_status
            );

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

        error: function (xhr) {



            showMessage(
                getAjaxErrorMessage(xhr, 'An error occurred while updating the machine.'),
                'error'
            );
        },
        complete: function () {
            mutationPending = false;
            controls.prop('disabled', false);
            addButton.prop('disabled', false);
        }

    });
});



/*
 * ==========================================
 * CALENDAR V2 - DELETE EXISTING MACHINES
 * ==========================================
 */

section.on('click', '.md-calendar-machine-delete', function () {

    if (mutationPending) return;

    const button = $(this);

    const row = button.closest('.md-calendar-machine-row');

    const machineId = row.attr('data-machine-id');

    const machineName = row.attr('data-machine-name');

    if (!machineId) {
        showMessage('Invalid machine ID.', 'error');
        return;
    }

    // Confirm deletion.
    if (!confirm(
        'Are you sure you want to delete the machine "' +
        machineName +
        '"?\n\nThis action cannot be undone.'
    )) {
        return;
    }

    mutationPending = true;
    const controls = row.find('button, input');
    controls.prop('disabled', true);
    addButton.prop('disabled', true);

    $.ajax({

        url: mdCalendarMachine.ajax_url,

        type: 'POST',

        data: {
            action: 'md_calendar_machine_delete',
            nonce: mdCalendarMachine.nonce,
            machine_id: machineId
        },

        success: function (response) {

            if (!response.success) {

                showMessage(response.data, 'error');

    

                return;
            }

            // Remove the deleted machine from the table.
            row.remove();

            // If no machines remain, restore the No Data row.
            if (!machineList.find('.md-calendar-machine-row').length) {

                const noDataRow = $('<tr>')
                    .addClass('md-calendar-machine-no-data');

                noDataRow.append(
                    $('<td>').text('No Data'),
                    $('<td>').text('No Data'),
                    $('<td>').text('No Data'),
                    $('<td>').text('No Data'),
                    $('<td>').text('-'),
                    $('<td>').text('No Data'),
                    $('<td>'),
                    $('<td>')
                );

                machineList.append(noDataRow);
            }

            showMessage('Machine deleted successfully.', 'success');
        },

        error: function (xhr) {

            showMessage(
                getAjaxErrorMessage(xhr, 'An error occurred while deleting the machine.'),
                'error'
            );


        },
        complete: function () {
            mutationPending = false;
            controls.prop('disabled', false);
            addButton.prop('disabled', false);
        }

    });

});

    

});





/*
 * Calendar V2
 * Shipment Details — Operator and Machine assignments.
 */
jQuery(function ($) {

    const panel = $('#md-calendar-shipment-assignment-panel');

    if (!panel.length) {
        return;
    }

    /*
    * Do not initialise assignment controls when
    * the workflow has locked shipment assignments
    * or the lock state cannot be validated.
    */
    if (
        panel.attr('data-assignment-lock-error') !== '0' ||
        panel.attr('data-operator-assignment-locked') !== '0' ||
        panel.attr('data-machine-assignment-locked') !== '0'
    ) {
        return;
    }

    /*
    * Non-Superadmins do not have assignment controls.
    */
    if (!panel.find('#md-calendar-save-operator-assignment').length) {
        return;
    }

    /*
     * Validate AJAX configuration.
     */
    if (
        typeof mdCalendarShipmentAssignment === 'undefined' ||
        !mdCalendarShipmentAssignment ||
        !mdCalendarShipmentAssignment.ajax_url ||
        !mdCalendarShipmentAssignment.nonce
    ) {
        console.error(
            'Calendar Shipment Assignment AJAX configuration is missing.'
        );
        return;
    }

    const shipmentId = String(
        panel.attr('data-shipment-id') || ''
    );

    if (!/^[1-9]\d*$/.test(shipmentId)) {
        console.error('Invalid shipment ID.');
        return;
    }

    const message = $('#md-calendar-shipment-assignment-message');

    /*
    * Validate an unsigned BIGINT assignment revision.
    */
    function isValidAssignmentRevision(revision) {

        if (
            typeof revision !== 'string' ||
            !/^(0|[1-9][0-9]{0,19})$/.test(revision) ||
            /[^0-9]/.test(revision)
        ) {
            return false;
        }

        if (
            revision.length === 20 &&
            revision > '18446744073709551615'
        ) {
            return false;
        }

        return true;

    }


    /*
    * Retrieve the assignment revision associated
    * with the currently loaded shipment page.
    */
    const assignmentRevision = String(
        panel.attr('data-assignment-revision') || ''
    );


    /*
    * Prevent assignment operations if the page
    * does not contain a valid revision.
    */
    if (!isValidAssignmentRevision(assignmentRevision)) {

        panel.find(
            '#md-calendar-assigned-operator, ' +
            '#md-calendar-assigned-machine'
        )
            .attr('aria-disabled', 'true')
            .on('click', function (event) {

                event.preventDefault();

            });

        panel.find('select, button').prop(
            'disabled',
            true
        );

        showMessage(
            'Invalid shipment assignment revision. Please refresh the page.',
            true
        );

        console.error(
            'Invalid shipment assignment revision.'
        );

        return;

    }

    /*
     * Prevent overlapping assignment requests.
     */
    let assignmentPending = false;

    /*
    * Prevent further assignment operations
    * when the current page can no longer
    * be trusted to represent the database.
    */
    let assignmentRefreshRequired = false;

    /*
     * Track the currently open assignment controls.
     */
    let activeAssignment = null;

    /*
     * Operator and Machine configuration.
     */
    const assignments = {

        operator: {

            link: panel.find(
                '#md-calendar-assigned-operator'
            ),

            controls: panel.find(
                '#md-calendar-operator-assignment-controls'
            ),

            select: panel.find(
                '#md-calendar-shipment-operator'
            ),

            save: panel.find(
                '#md-calendar-save-operator-assignment'
            ),

            cancel: panel.find(
                '#md-calendar-cancel-operator-assignment'
            ),

            emptyLabel: 'Assign Operator',

            savedValue: ''

        },

        machine: {

            link: panel.find(
                '#md-calendar-assigned-machine'
            ),

            controls: panel.find(
                '#md-calendar-machine-assignment-controls'
            ),

            select: panel.find(
                '#md-calendar-shipment-machine'
            ),

            save: panel.find(
                '#md-calendar-save-machine-assignment'
            ),

            cancel: panel.find(
                '#md-calendar-cancel-machine-assignment'
            ),

            emptyLabel: 'Assign Machine',

            savedValue: ''

        }

    };

    /*
    * Retrieve the actual persisted assignment values
    * independently of the available dropdown options.
    */
    const persistedOperatorId = panel.attr(
        'data-assigned-operator-id'
    );

    const persistedMachineId = panel.attr(
        'data-assigned-machine-id'
    );

    /*
    * Validate the persisted assignment attributes.
    *
    * Empty strings represent unassigned values.
    * Missing or malformed attributes must not be
    * interpreted as unassigned values.
    */
    if (
        typeof persistedOperatorId !== 'string' ||
        typeof persistedMachineId !== 'string' ||
        (
            persistedOperatorId !== '' &&
            !/^[1-9][0-9]*$/.test(persistedOperatorId)
        ) ||
        /[^0-9]/.test(persistedOperatorId) ||
        (
            persistedMachineId !== '' &&
            (
                persistedMachineId.length !== 36 ||
                !/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i.test(
                    persistedMachineId
                )
            )
        )
    ) {

        requireAssignmentRefresh(
            'Invalid persisted shipment assignment data. Please refresh the page.'
        );

        Object.keys(assignments).forEach(function (type) {

            assignments[type].link.on(
                'click',
                function (event) {

                    event.preventDefault();

                }
            );

        });

        console.error(
            'Invalid persisted shipment assignment data.'
        );

        return;

    }

    /*
    * Store the actual persisted assignment values.
    */
    assignments.operator.savedValue = persistedOperatorId;

    assignments.machine.savedValue = persistedMachineId;


    /*
     * Display an assignment message.
     */
    function showMessage(text, isError) {

        message
            .stop(true, true)
            .text(text)
            .css(
                'color',
                isError ? '#b32d2e' : '#008a20'
            )
            .show();

    }

    /*
     * Clear the current assignment message.
     */
    function clearMessage() {

        message
            .stop(true, true)
            .empty()
            .hide();

    }


    /*
    * Increment a decimal revision string
    * without using JavaScript Number.
    */
    function incrementAssignmentRevision(revision) {

        if (
            !isValidAssignmentRevision(revision) ||
            revision === '18446744073709551615'
        ) {
            return null;
        }

        const digits = revision.split('');

        const nextDigit = {

            '0': '1',
            '1': '2',
            '2': '3',
            '3': '4',
            '4': '5',
            '5': '6',
            '6': '7',
            '7': '8',
            '8': '9'

        };

        for (let i = digits.length - 1; i >= 0; i--) {

            if (digits[i] === '9') {

                digits[i] = '0';

            } else {

                digits[i] = nextDigit[digits[i]];

                return digits.join('');

            }

        }

        return '1' + digits.join('');

    }


    /*
    * Disable further assignment operations
    * until the shipment page has been refreshed.
    */
    function requireAssignmentRefresh(text) {

        assignmentRefreshRequired = true;

        setAssignmentPending(false);

        showMessage(
            text,
            true
        );

    }


    /*
     * Retrieve meaningful PHP AJAX errors.
     */
    function getAjaxErrorMessage(xhr, fallback) {

        if (
            xhr &&
            xhr.responseJSON &&
            typeof xhr.responseJSON.data === 'string' &&
            xhr.responseJSON.data.trim()
        ) {
            return xhr.responseJSON.data;
        }

        if (
            xhr &&
            xhr.status === 403 &&
            String(xhr.responseText).trim() === '-1'
        ) {
            return 'Security check failed. Please refresh the page and try again.';
        }

        return fallback;

    }


    /*
    * Update the Save button according to the
    * currently selected assignment option.
    */
    function updateAssignmentSaveState(type) {

        const assignment = assignments[type];

        const selectedValue = assignment.select.val();

        const selectedOption = assignment.select.find(
            'option:selected'
        );

        const selectionValid = (
            selectedValue !== null &&
            typeof selectedValue === 'string' &&
            selectedOption.length === 1 &&
            !selectedOption.prop('disabled')
        );

        assignment.save.prop(
            'disabled',
            assignmentPending ||
            assignmentRefreshRequired ||
            !selectionValid
        );

    }


    /*
     * Close an assignment editor.
     */
    function closeAssignment(type) {

        const assignment = assignments[type];

        assignment.select.val(
            assignment.savedValue
        );

        assignment.controls.hide();

        assignment.link.show();

        if (activeAssignment === type) {
            activeAssignment = null;
        }

    }


    /*
    * Open an assignment editor.
    */
    function openAssignment(type) {

        if (
            assignmentPending ||
            assignmentRefreshRequired
        ) {
            return;
        }

        clearMessage();

        if (activeAssignment) {
            closeAssignment(activeAssignment);
        }

        const assignment = assignments[type];

        /*
        * Restore the actual persisted assignment,
        * including an unavailable assignment option.
        */
        assignment.select.val(
            assignment.savedValue
        );

        assignment.link.hide();

        assignment.controls.show();

        activeAssignment = type;

        /*
        * Prevent saving an unavailable assignment
        * until an eligible option has been selected.
        */
        updateAssignmentSaveState(type);

        assignment.select.trigger('focus');

    }



    /*
     * Enable or disable assignment controls.
     */

    function setAssignmentPending(pending) {

        assignmentPending = pending;

        const controlsDisabled = (
            pending ||
            assignmentRefreshRequired
        );

        Object.keys(assignments).forEach(function (type) {

            const assignment = assignments[type];

            assignment.select.prop(
                'disabled',
                controlsDisabled
            );

            updateAssignmentSaveState(type);

            assignment.cancel.prop(
                'disabled',
                controlsDisabled
            );

            assignment.link.attr(
                'aria-disabled',
                controlsDisabled ? 'true' : 'false'
            );

        });

    }


    /*
     * Save an Operator or Machine assignment.
     */
    function saveAssignment(type) {

        if (
            assignmentPending ||
            assignmentRefreshRequired ||
            activeAssignment !== type
        ) {
            return;
        }

        const assignment = assignments[type];

        const selectedValue = assignment.select.val();

        const selectedOption = assignment.select.find(
            'option:selected'
        );

        /*
        * Reject unavailable or invalid selections.
        *
        * An empty string remains a valid deliberate
        * selection of "Not assigned".
        */
        if (
            selectedValue === null ||
            typeof selectedValue !== 'string' ||
            selectedOption.length !== 1 ||
            selectedOption.prop('disabled')
        ) {

            showMessage(
                'Please select an available assignment or Not assigned.',
                true
            );

            updateAssignmentSaveState(type);

            return;

        }

        const assignmentId = selectedValue;

        /*
        * Independently determine whether the requested
        * assignment differs from the persisted assignment.
        */
        const expectedAssignmentChanged = (
            assignmentId !== assignment.savedValue
        );

        /*
        * Coordinate assignment saving with
        * pre-production saving operations.
        */
        const requestName =
            'assignment-' + type;

        if (
            !window.mdCalendarSection3Page.beginRequest(
                requestName,
                0,
                expectedAssignmentChanged
            )
        ) {

            return;
        }

        clearMessage();

        setAssignmentPending(true);

        $.ajax({

            url: mdCalendarShipmentAssignment.ajax_url,

            type: 'POST',

            dataType: 'json',

            data: {

                action: 'md_calendar_shipment_assignment_save',

                nonce: mdCalendarShipmentAssignment.nonce,

                shipment_id: shipmentId,

                assignment_type: type,

                assignment_id: assignmentId,

                expected_assignment_revision: assignmentRevision

            },

            success: function (response) {
                /* new code */
                if (
                    !response ||
                    response.success !== true ||
                    !response.data ||
                    typeof response.data !== 'object' ||
                    Array.isArray(response.data)
                ) {

                    const errorMessage = (
                        response &&
                        typeof response.data === 'string'
                    )
                        ? response.data
                        : 'Unable to verify the assignment response.';

                    requireAssignmentRefresh(
                        errorMessage + ' Please refresh the page.'
                    );

                    return;

                }
                /* new code */

                const data = response.data;

                /*
                * Validate the returned assignment details.
                */
                if (
                    response.success !== true ||
                    String(data.shipment_id) !== shipmentId ||
                    data.assignment_type !== type ||
                    typeof data.assignment_id !== 'string' ||
                    data.assignment_id !== assignmentId ||
                    typeof data.assignment_name !== 'string' ||
                    typeof data.assignment_changed !== 'boolean' ||
                    !isValidAssignmentRevision(
                        data.assignment_revision
                    )
                ) {

                    requireAssignmentRefresh(
                        'Unexpected server response. Please refresh the page.'
                    );

                    return;

                }

                /*
                * Independently verify that the reported assignment
                * change matches the requested assignment operation.
                */
                if (
                    data.assignment_changed !== expectedAssignmentChanged
                ) {

                    requireAssignmentRefresh(
                        'The assignment change could not be verified. Please refresh the page.'
                    );

                    return;

                }

                /*
                * Determine the exact revision expected
                * following the independently verified operation.
                */
                const expectedSavedRevision = (
                    expectedAssignmentChanged
                )
                    ? incrementAssignmentRevision(
                        assignmentRevision
                    )
                    : assignmentRevision;


                /*
                * Verify that the returned revision is
                * consistent with the reported operation.
                */
                if (
                    expectedSavedRevision === null ||
                    data.assignment_revision !== expectedSavedRevision
                ) {

                    requireAssignmentRefresh(
                        'The saved assignment revision could not be verified. Please refresh the page.'
                    );

                    return;

                }


                /*
                 * Store the successfully saved assignment.
                 */
                assignment.savedValue = data.assignment_id;

                /*
                 * Update the displayed assignment name.
                 */
                assignment.link.text(
                    assignment.savedValue
                        ? data.assignment_name
                        : assignment.emptyLabel
                );

                /*
                 * Close the editor.
                 */
                closeAssignment(type);

                /*
                 * Display the success message.
                 */
                showMessage(
                    data.message || 'Assignment saved successfully.',
                    false
                );

                if (data.assignment_changed === true) {

                    /*
                    * Prevent further assignment operations
                    * while the updated page is being loaded.
                    */
                    assignmentRefreshRequired = true;

                    setAssignmentPending(false);

                    window.mdCalendarSection3Page.reloadPage();

                    return;

                }

            },
            error: function (xhr) {

                let errorMessage = getAjaxErrorMessage(
                    xhr,
                    'Unable to verify the assignment operation. Please refresh the page.'
                );

                /*
                * All rejected or uncertain assignment requests
                * require the shipment page to be refreshed
                * before further assignment operations.
                */
                if (!/refresh the page/i.test(errorMessage)) {

                    errorMessage += ' Please refresh the page.';

                }

                requireAssignmentRefresh(
                    errorMessage
                );

            },
            complete: function () {

                /*
                * Preserve the shared refresh restriction
                * following an uncertain assignment result.
                */
                if (assignmentRefreshRequired) {

                    window.mdCalendarSection3Page.requireRefresh();
                }

                window.mdCalendarSection3Page.endRequest(
                    requestName
                );

                setAssignmentPending(false);

            }

        });

    }

    /*
     * Register Operator and Machine events.
     */
    Object.keys(assignments).forEach(function (type) {

        const assignment = assignments[type];

        /*
         * Open assignment controls.
         */
        assignment.link.on('click', function (event) {

            event.preventDefault();

            if (
                assignmentPending ||
                assignmentRefreshRequired
            ) {
                return;
            }

            openAssignment(type);

        });

        /*
         * Cancel an assignment change.
         */
        assignment.cancel.on('click', function () {

            if (
                assignmentPending ||
                assignmentRefreshRequired
            ) {
                return;
            }

            closeAssignment(type);

            clearMessage();

        });

        /*
        * Re-evaluate the Save button whenever
        * the assignment selection changes.
        */
        assignment.select.on('change', function () {

            updateAssignmentSaveState(type);

        });

        /*
         * Save the selected assignment.
         */
        assignment.save.on('click', function () {

            saveAssignment(type);

        });

    });

});



/*
 * Calendar V2 — Section 2 workflow.
 */
jQuery(function ($) {

    const $workflow = $('#md-calendar-section-2-workflow');

    if (!$workflow.length) {
        return;
    }

    /*
     * Interface elements.
     */
    const $acceptButton = $workflow.find(
        '#md-calendar-critical-information-accept'
    );

    const $saveButton = $workflow.find(
        '#md-calendar-section-2-save'
    );

    const $message = $workflow.find(
        '#md-calendar-section-2-message'
    );

    /*
     * Shipment and workflow information.
     */
    const shipmentId = $workflow.attr(
        'data-shipment-id'
    );

    const assignmentRevision = $workflow.attr(
        'data-assignment-revision'
    );

    const criticalHash = $workflow.attr(
        'data-critical-hash'
    );

    const canComplete = (
        $workflow.attr('data-can-complete') === '1'
    );

    const criticalRequired = (
        $workflow.attr('data-critical-required') === '1'
    );

    let sectionComplete = (
        $workflow.attr('data-section-complete') === '1'
    );

    /*
     * Temporary client-side workflow state.
     */
    let criticalAccepted = false;
    let requestPending = false;
    let refreshRequired = false;

    /*
     * Preserve the original Save button label.
     */
    const originalSaveLabel = $saveButton.text().trim();

    /*
     * Display a workflow message.
     */
    function showMessage(message, type) {

        $message.removeClass(
            'md-calendar-section-2-success ' +
            'md-calendar-section-2-error' +
            'md-calendar-section-2-warning'
        );

        if (type === 'success') {

            $message.addClass(
                'md-calendar-section-2-success'
            );

        } else if (type === 'error') {

            $message.addClass(
                'md-calendar-section-2-error'
            );

        } else if (type === 'warning') {

            $message.addClass(
                'md-calendar-section-2-warning'
            );

        }

        $message.text(message);

    }

    /*
     * Synchronise the interface with the current state.
     */
    function updateControls() {

        const controlsLocked = (
            !canComplete ||
            sectionComplete ||
            requestPending ||
            refreshRequired
        );

        $acceptButton.prop(
            'disabled',
            controlsLocked ||
            !criticalRequired ||
            criticalAccepted
        );

        $saveButton.prop(
            'disabled',
            controlsLocked ||
            (criticalRequired && !criticalAccepted)
        );

        $saveButton.text(
            requestPending
                ? 'Saving...'
                : originalSaveLabel
        );

    }

    /*
     * Completed or read-only workflow.
     */
    if (sectionComplete || !canComplete) {

        updateControls();

        return;

    }

    /*
     * Validate the dedicated AJAX configuration.
     */
    if (
        typeof mdCalendarSection2 === 'undefined' ||
        !mdCalendarSection2.ajax_url ||
        !mdCalendarSection2.nonce
    ) {

        refreshRequired = true;

        showMessage(
            'Section 2 could not be initialised. Please refresh the page.',
            'error'
        );

        updateControls();

        return;

    }

    /*
     * Validate the displayed workflow identifiers.
     */
    if (
        !/^[1-9][0-9]*$/.test(shipmentId || '') ||
        !/^(0|[1-9][0-9]{0,19})$/.test(
            assignmentRevision || ''
        ) ||
        !/^[a-f0-9]{64}$/.test(criticalHash || '')
    ) {

        refreshRequired = true;

        showMessage(
            'Invalid workflow information. Please refresh the page.',
            'error'
        );

        updateControls();

        return;

    }

    /*
     * Initialise the Accept and Save controls.
     */
    updateControls();

    /*
     * Accept Critical Information.
     *
     * This is temporary until Save succeeds.
     */
    $acceptButton.on('click', function (e) {

        e.preventDefault();

        if (
            !canComplete ||
            sectionComplete ||
            requestPending ||
            refreshRequired ||
            !criticalRequired ||
            criticalAccepted
        ) {
            return;
        }

        criticalAccepted = true;

        $acceptButton.text('Accepted');

        showMessage(
            'Critical information acknowledged. Acceptance has not yet been saved.',
            'warning'
        );

        updateControls();

    });

    /*
     * Save Section 2.
     */
    $saveButton.on('click', function (e) {

        e.preventDefault();

        if (
            !canComplete ||
            sectionComplete ||
            requestPending ||
            refreshRequired ||
            (criticalRequired && !criticalAccepted)
        ) {
            return;
        }

        requestPending = true;

        updateControls();

        showMessage(
            'Saving Section 2...',
            ''
        );

        $.ajax({

            url: mdCalendarSection2.ajax_url,

            type: 'POST',

            dataType: 'json',

            timeout: 30000,

            data: {

                action: 'md_calendar_section_2_save',

                nonce: mdCalendarSection2.nonce,

                shipment_id: shipmentId,

                assignment_revision: assignmentRevision,

                critical_hash: criticalHash,

                accepted: criticalAccepted ? '1' : '0'

            }

        })

        .done(function (response) {

            /*
             * Validate the AJAX response.
             */
            if (
                !response ||
                response.success !== true ||
                !response.data ||
                response.data.section_2_complete !== true ||
                String(response.data.shipment_id) !== shipmentId ||
                typeof response.data.critical_accepted !== 'boolean' ||
                typeof response.data.already_completed !== 'boolean'
            ) {

                refreshRequired = true;

                showMessage(
                    'The saved workflow could not be confirmed. Please refresh the page.',
                    'error'
                );

                return;

            }

            /*
             * Prevent further Save requests.
             */
            sectionComplete = true;

            showMessage(

                response.data.critical_accepted

                    ? 'Critical information has been accepted'

                    : 'Section 2 saved successfully.',

                'success'

            );

            /*
             * Reload the page so PHP can display the
             * saved snapshot and completed workflow state.
             */
            window.location.reload();

        })

        .fail(function (xhr, textStatus) {

            let errorMessage =
                'Unable to save Section 2. Please try again.';

            /*
             * Retrieve the server-side error message.
             */
            if (
                xhr.responseJSON &&
                typeof xhr.responseJSON.data === 'string'
            ) {

                errorMessage = xhr.responseJSON.data;

            }

            /*
             * Permissions or workflow information
             * may have changed since the page loaded.
             */
            if (
                xhr.status === 403 ||
                xhr.status === 409
            ) {

                refreshRequired = true;

                if (!xhr.responseJSON) {

                    errorMessage =
                        'Your permissions or workflow information may have changed. Please refresh the page.';

                }

            }

            /*
             * A timed-out or interrupted request may
             * already have been committed by the server.
             */
            if (
                textStatus === 'timeout' ||
                textStatus === 'parsererror' ||
                xhr.status === 0
            ) {

                refreshRequired = true;

                errorMessage =
                    'The Save result could not be confirmed. Please refresh the page before continuing.';

            }

            showMessage(
                errorMessage,
                'error'
            );

        })

        .always(function () {

            requestPending = false;

            updateControls();

        });

    });

});




/*
 * Calendar V2
 * Section 3 - Shared page protection.
 *
 * Unsaved input detection.
 * Saving request coordination.
 * Scroll position restoration.
 */
(function ($) {

    "use strict";

    const scrollKey =
        "mdCalendarSection3Scroll:" +
        window.location.pathname +
        window.location.search;

    let activeRequest = null;

    let reloadPending = false;

    let refreshRequired = false;

    let pendingScrollPosition = null;

    /*
    * Prevent interaction with assessment and
    * assignment controls during saving requests.
    *
    * Do not modify individual disabled states.
    */


   function setInteractionLocked(locked) {

        const $containers = $(

            '#md-calendar-shipment-assignment-panel, ' +

            '#md-calendar-question-1, ' +
            '#md-calendar-question-2, ' +
            '#md-calendar-question-3, ' +
            '#md-calendar-question-4, ' +
            '#md-calendar-question-5, ' +
            '#md-calendar-question-6, ' +
            '#md-calendar-question-7, ' +
            '#md-calendar-question-8, ' +

            '#md-calendar-section-3-workflow'
        );

        $containers.each(function () {

            if (locked) {

                this.setAttribute("inert", "");

            } else {

                this.removeAttribute("inert");
            }

        });

        /*
        * Notify the Section 3 Final Save controller
        * that the shared interaction state has changed.
        */
        $(document).trigger(
            "mdCalendarSection3InteractionChanged"
        );
    }


    /*
     * Retrieve the question container.
     */
    function getQuestion(questionNo) {

        return $(
            "#md-calendar-question-" +
            questionNo
        );
    }

    /*
     * Retrieve the selected radio value.
     */
    function getRadioValue($radios) {

        return String(
            $radios.filter(":checked").val() || ""
        );
    }

    /*
     * Detect unsaved input within
     * an individual question.
     */
    function hasUnsavedInputs(questionNo) {

        const $question =
            getQuestion(questionNo);

        if (
            !$question.length ||
            $question.attr("data-error") === "1"
        ) {

            return false;
        }

        const savedAnswer = String(
            $question.attr("data-answer") || ""
        );

        const completed = (
            $question.attr("data-completed") === "1"
        );

        const approved = (
            $question.attr("data-approved") === "1"
        );

        if (completed) {

            return false;
        }

        /*
         * Questions 1, 2, 3, 4 and 6.
         */
        if (
            [1, 2, 3, 4, 6].includes(questionNo)
        ) {

            const $radios = $question.find(
                'input[name="md_calendar_question_' +
                questionNo +
                '"]'
            );

            if (
                savedAnswer === "" &&
                $radios.filter(":enabled").length &&
                getRadioValue($radios) !== savedAnswer
            ) {

                return true;
            }
        }

        /*
         * Question 5 adhesive inputs.
         */
        if (
            questionNo === 5 &&
            savedAnswer === ""
        ) {

            const $adhesive = $question.find(
                "#md-calendar-question-5-adhesive-type"
            );

            const $matches = $question.find(
                'input[name="md_calendar_question_5_matches"]'
            );

            const $side = $question.find(
                'input[name="md_calendar_question_5_side"]'
            );

            if (
                $adhesive.is(":enabled") &&
                String($adhesive.val() || "") !==
                    String(
                        $question.attr(
                            "data-adhesive-type"
                        ) || ""
                    )
            ) {

                return true;
            }

            if (
                $matches.filter(":enabled").length &&
                getRadioValue($matches) !==
                    String(
                        $question.attr(
                            "data-adhesive-matches"
                        ) || ""
                    )
            ) {

                return true;
            }

            if (
                $side.filter(":enabled").length &&
                getRadioValue($side) !==
                    String(
                        $question.attr(
                            "data-adhesive-side-identified"
                        ) || ""
                    )
            ) {

                return true;
            }
        }

        /*
         * Unsaved internal approval selection.
         */
        if (questionNo <= 6) {

            const $approval = $question.find(
                "#md-calendar-question-" +
                questionNo +
                "-approval-checkbox"
            );

            if (
                $approval.is(":enabled") &&
                $approval.prop("checked") !== approved
            ) {

                return true;
            }
        }

        /*
         * Question 7 manufacturing inputs.
         */
        if (questionNo === 7) {

            const $radios = $question.find(
                "#md-calendar-question-7-yes, " +
                "#md-calendar-question-7-no"
            );

            if (
                savedAnswer === "" &&
                $radios.filter(":enabled").length &&
                getRadioValue($radios) !== savedAnswer
            ) {

                return true;
            }

            /*
             * Concession inputs are temporary until
             * the Add button is successfully submitted.
             */
            const $concessionInputs = $question.find(

                "#md-calendar-question-7-reason, " +

                "#md-calendar-question-7-concession-number, " +

                "#md-calendar-question-7-authoriser-email"
            );

            const hasConcessionInput =
                $concessionInputs
                    .filter(":enabled")
                    .toArray()
                    .some(function (input) {

                        return String(
                            $(input).val() || ""
                        ).trim() !== "";

                    });
            /* new code */
            if (hasConcessionInput) {

                return true;
            }
        }

        /*
         * Question 8 Materials Checker selection.
         *
         * Selecting a checker is an unsaved
         * input until successfully submitted.
         */
        if (
            questionNo === 8 &&
            savedAnswer === ""
        ) {

            const $checker = $question.find(
                "#md-calendar-question-8-checker"
            );

            if (
                $checker.is(":enabled") &&
                String(
                    $checker.val() || ""
                ) !== ""
            ) {

                return true;
            }
        }

        return false;
    }
    /* new code */
    /*
     * Retrieve all questions containing
     * unsaved input.
     *
     * Exclude the question currently being saved.
     */
    function getUnsavedQuestions(excludedQuestion) {

        const unsavedQuestions = [];

        for (
            let questionNo = 1;
            questionNo <= 8;
            questionNo++
        ) {

            if (
                questionNo !== Number(excludedQuestion) &&
                hasUnsavedInputs(questionNo)
            ) {

                unsavedQuestions.push(questionNo);
            }
        }

        return unsavedQuestions;
    }

    /*
     * Obtain confirmation before an operation
     * that will reload the shipment page.
     */
    function confirmUnsavedInputs(excludedQuestion) {

        const unsavedQuestions =
            getUnsavedQuestions(excludedQuestion);

        if (!unsavedQuestions.length) {

            return true;
        }

        return window.confirm(

            "There are unsaved inputs in Question(s): " +

            unsavedQuestions.join(", ") +

            ".\n\n" +

            "Continuing will reload this page and " +

            "discard those unsaved inputs.\n\n" +

            "Click Cancel to return to the assessment " +

            "without saving this operation."
        );
    }

    /*
     * Begin an exclusive saving request.
     */
    function beginRequest(
        requestName,
        questionNo,
        willReload
    ) {

        if (
            activeRequest !== null ||
            reloadPending ||
            refreshRequired
        ) {

            return false;
        }

        if (
            willReload &&
            !confirmUnsavedInputs(questionNo)
        ) {

            return false;
        }

        activeRequest = requestName;

        setInteractionLocked(true);

        return true;
    }

    /*
     * Release a successfully completed
     * non-reloading request.
     */
    function endRequest(requestName) {

        if (activeRequest !== requestName) {

            return;
        }

        activeRequest = null;

        /*
        * Only restore interaction if the page
        * remains in a valid, usable state.
        */
        if (
            !reloadPending &&
            !refreshRequired
        ) {

            setInteractionLocked(false);
        }
    }

    /*
     * Prevent further saving operations
     * when the database outcome is uncertain.
     */
    function requireRefresh() {

        refreshRequired = true;

        setInteractionLocked(true);
    }

    /*
     * Save the current scroll position.
     */
    function rememberScrollPosition() {

        try {

            window.sessionStorage.setItem(

                scrollKey,

                JSON.stringify({

                    x: window.scrollX,

                    y: window.scrollY,

                    savedAt: Date.now()
                })
            );

        } catch (error) {

            /*
             * Storage may be unavailable.
             *
             * Do not prevent a successful
             * database operation from reloading.
             */
        }
    }

    /*
     * Reload following a confirmed successful
     * database operation.
     */
    function reloadPage() {

        reloadPending = true;

        setInteractionLocked(true);

        rememberScrollPosition();

        window.location.reload();
    }

    /*
     * Restore the previous scroll position
     * once the page has finished loading.
     */
    function restoreScrollPosition() {

        let position = null;

        try {

            const stored =
                window.sessionStorage.getItem(
                    scrollKey
                );

            if (!stored) {

                return;
            }

            window.sessionStorage.removeItem(
                scrollKey
            );

            position = JSON.parse(stored);

        } catch (error) {

            return;
        }

        if (
            !position ||
            !Number.isFinite(position.x) ||
            !Number.isFinite(position.y) ||
            !Number.isFinite(position.savedAt) ||
            position.x < 0 ||
            position.y < 0 ||
            Date.now() - position.savedAt > 120000
        ) {

            return;
        }


        /*
        * Retain the restored position temporarily
        * for the initial Question 7 refresh.
        */
        pendingScrollPosition = position;

        window.requestAnimationFrame(function () {

            window.requestAnimationFrame(function () {

                window.scrollTo(
                    position.x,
                    position.y
                );

            });

        });

        /*
        * Do not override deliberate user scrolling.
        */
        $(window).one(

            "wheel.mdCalendarScrollRestore " +
            "touchstart.mdCalendarScrollRestore " +
            "pointerdown.mdCalendarScrollRestore " +
            "keydown.mdCalendarScrollRestore",

            function () {

                pendingScrollPosition = null;

                $(window).off(
                    ".mdCalendarScrollRestore"
                );
            }
        );

    }

    /*
    * Restore the position once more after
    * Question 7 has refreshed its layout.
    */
    function restoreAfterManufacturingRefresh() {

        if (!pendingScrollPosition) {

            return;
        }

        const position =
            pendingScrollPosition;

        pendingScrollPosition = null;

        $(window).off(
            ".mdCalendarScrollRestore"
        );

        if (
            Date.now() - position.savedAt > 120000
        ) {

            return;
        }

        window.requestAnimationFrame(function () {

            window.scrollTo(
                position.x,
                position.y
            );

        });
    }

    /*
     * Shared interface used by the individual
     * pre-production question controllers.
     */
    window.mdCalendarSection3Page = {

        hasUnsavedInputs:
            hasUnsavedInputs,

        getUnsavedQuestions:
            getUnsavedQuestions,

        confirmUnsavedInputs:
            confirmUnsavedInputs,

        beginRequest:
            beginRequest,

        endRequest:
            endRequest,

        requireRefresh:
            requireRefresh,

        reloadPage:
            reloadPage,

        restoreAfterManufacturingRefresh:
            restoreAfterManufacturingRefresh,    

        isBusy: function () {

            return (

                activeRequest !== null ||

                reloadPending ||

                refreshRequired
            );
        }
    };

    /*
     * Restore scroll position on page load.
     */
    if (document.readyState === "complete") {

        restoreScrollPosition();

    } else {

        $(window).one(
            "load.mdCalendarSection3Page",
            restoreScrollPosition
        );
    }

})(jQuery);




/*
 * Calendar V2 — CR-01 / IMP-06.
 * Unified Section 3 controls; only the server-rendered versioned state
 * determines saved answers, completion, scope and permissions.
 * Every confirmed mutation reloads the authoritative page.
 */
jQuery(function ($) {
    "use strict";

    const $panel = $("#postbox-toggle-2");
    const $workflow = $("#md-calendar-section-3-workflow");
    if ($workflow.length !== 1 || $workflow.attr("data-workflow-version") !== "2") {
        return;
    }

    const page = window.mdCalendarSection3Page;
    const config = window.mdCalendarSection3;
    const $questions = $panel.find("[data-question-no][data-answer-token]");
    const $final = $("#md-calendar-section-3-save");
    const $finalMessage = $("#md-calendar-section-3-message");
    const css = "md-calendar-shipments-admin-page__";
    const flag = ($el, name) => $el.attr("data-" + name) === "1";
    const value = ($el) => String($el.val() || "");
    const attr = ($el, name) => String($el.attr("data-" + name) || "");
    const qNo = ($q) => Number(attr($q, "question-no"));
    const find = ($q, suffix) => $q.find("#md-calendar-question-" + qNo($q) + "-" + suffix);
    const radio = ($q, name) => value($q.find('input[name="' + name + '"]:checked'));
    const answer = ($q) => radio($q, "md_calendar_question_" + qNo($q));
    const validScope = (scope) => scope === "stock" || scope === "manufacturing";
    const validChoice = (choice) => choice === "yes" || choice === "no";
    const base = {
        shipment_id: attr($workflow, "shipment-id"),
        assignment_revision: attr($workflow, "assignment-revision")
    };

    function message($q, text) {
        const $target = $q.length ? find($q, "message") : $finalMessage;
        if (qNo($q) === 7) {
            $target.find("p").text(text).removeClass(css + "message-submitted").addClass(css + "message-alert");
        } else {
            $target.text(text).removeClass(css + "message-submitted").addClass(css + "message-alert");
        }
        $target.show();
    }

    function failClosed($q, text) {
        message($q, text + " Please refresh the page before continuing.");
        if (page && typeof page.requireRefresh === "function") {
            page.requireRefresh();
        }
        $questions.find(":input").prop("disabled", true);
        $final.prop("disabled", true);
        window.alert(text + "\nPlease refresh the page before continuing.");
    }

    // A missing configuration on a read-only page is not an error.
    // An interactive page without it must not expose usable controls.
    if (!page || !config || !config.ajax_url || !config.nonce ||
        !/^[1-9][0-9]*$/.test(base.shipment_id) ||
        !/^(0|[1-9][0-9]*)$/.test(base.assignment_revision) ||
        $questions.length !== 8) {
        const active = $questions.find(":input:enabled").length || $final.is(":enabled");
        $questions.find(":input").prop("disabled", true);
        $final.prop("disabled", true);
        if (active) {
            message($(), "Section 3 configuration is unavailable. Please refresh the page.");
        }
        return;
    }

    // Client-side checks only enable draft input controls. PHP remains
    // the authority and revalidates all evidence inside the transaction.
    function adhesiveDraft($q) {
        const type = value(find($q, "adhesive-type"));
        const matches = type === "a1" || type === "a2"
            ? radio($q, "md_calendar_question_5_matches") : "";
        const side = type === "a1" ? radio($q, "md_calendar_question_5_side") : "";
        return {
            adhesive_type: type,
            adhesive_matches: matches,
            adhesive_side_identified: side
        };
    }

    function validAdhesive(d) {
        return d.adhesive_type === "a0" ||
            (d.adhesive_type === "a1" && validChoice(d.adhesive_matches) && validChoice(d.adhesive_side_identified)) ||
            (d.adhesive_type === "a2" && validChoice(d.adhesive_matches));
    }

    function concessionDraft($q) {
        return {
            scope: value(find($q, "scope")),
            reason: value(find($q, "reason")).trim(),
            concession_number: value(find($q, "concession-number")).trim(),
            authoriser_email: value(find($q, "authoriser-email")).trim()
        };
    }

    function validConcession($q, d) {
        const input = find($q, "authoriser-email")[0];
        return validScope(d.scope) && flag($q, "can-add-" + d.scope + "-concession") &&
            d.reason.length > 0 && d.concession_number.length > 0 &&
            d.authoriser_email.length > 0 && !!input && input.checkValidity();
    }

    function updateControls($q) {
        const n = qNo($q);
        const done = flag($q, "completed");
        const mayApprove = n <= 6 && flag($q, "can-approve") &&
            find($q, "approval-checkbox").prop("checked");
        let submit = false;
        if (n === 5 && flag($q, "can-answer")) {
            const d = adhesiveDraft($q);
            const matches = d.adhesive_type === "a1" || d.adhesive_type === "a2";
            const side = d.adhesive_type === "a1";
            find($q, "matches").toggle(matches).find(":input").prop("disabled", !matches);
            find($q, "side").toggle(side).find(":input").prop("disabled", !side);
            find($q, "matches-advisory").toggle(matches);
            find($q, "side-advisory").toggle(side);
            submit = validAdhesive(d);
        } else if (n === 7) {
            submit = flag($q, "can-answer-yes") && answer($q) === "yes";
            find($q, "add").prop("disabled", !validConcession($q, concessionDraft($q)));
        } else if (n === 8) {
            const selected = value(find($q, "checker"));
            submit = flag($q, "can-submit") && selected !== "" &&
                selected === attr($q, "current-user-id");
            if (!done && flag($q, "can-submit")) {
                find($q, "checker-email").text(submit ? attr($q, "current-user-email") : "");
                find($q, "checker-details").toggle(submit);
            }
        } else if (n >= 1 && n <= 6) {
            submit = flag($q, "can-answer") && answer($q) === "yes";
        }
        find($q, "submit").prop("disabled", done || !(submit || mayApprove));
    }

    function resetRadioToSaved($q) {
        const saved = attr($q, "answer");
        $q.find('input[name="md_calendar_question_' + qNo($q) + '"]').each(function () {
            this.checked = this.value === saved;
        });
        updateControls($q);
    }

    function errorMessage(response, fallback) {
        if (response && typeof response.data === "string" && response.data) {
            return response.data;
        }
        if (response && response.data && typeof response.data.message === "string") {
            return response.data.message;
        }
        return fallback;
    }

    function actionName(n, operation) {
        if (operation === "undo") return "md_calendar_pre_production_undo";
        if (n === 5) return "md_calendar_adhesive_check_save";
        if (n === 7) return "md_calendar_manufacturing_check_save";
        if (n === 8) return "md_calendar_materials_check_save";
        return "md_calendar_standard_check_save";
    }

    // Never update saved answers client-side and never retry a mutation
    // whose database outcome may be uncertain.
    function send($q, operation, fields) {
        const n = $q.length ? qNo($q) : 0;
        const requestName = "cr01-" + n + "-" + operation;
        const final = n === 0;
        if (page.isBusy()) {
            return false;
        }
        if (!final && (
            attr($q, "shipment-id") !== base.shipment_id ||
            attr($q, "assignment-revision") !== base.assignment_revision ||
            flag($q, "error")
        )) {
            failClosed($q, "The question context could not be verified.");
            return false;
        }
        if (!page.beginRequest(requestName, n, true)) {
            return false;
        }

        const data = Object.assign({}, base, {
            action: final ? "md_calendar_section_3_save" : actionName(n, operation),
            nonce: config.nonce
        }, final ? {} : {
            question_no: String(n),
            answer_token: attr($q, "answer-token"),
            operation: operation
        }, fields || {});

        $.ajax({
            url: config.ajax_url,
            type: "POST",
            data: data,
            dataType: "json"
        }).done(function (response) {
            const saved = response && response.data;
            if (!response || response.success !== true || !saved ||
                String(saved.shipment_id) !== base.shipment_id ||
                String(saved.assignment_revision) !== base.assignment_revision ||
                saved.reload_required !== true ||
                (final ? saved.section_3_complete !== true :
                    String(saved.question_no) !== String(n) || saved.operation !== operation)) {
                failClosed($q, errorMessage(response, "The saved workflow response could not be verified."));
                return;
            }
            if (typeof saved.notification_warning === "string" && saved.notification_warning !== "") {
                window.alert(saved.notification_warning);
            }
            page.reloadPage();
        }).fail(function (xhr) {
            const text = errorMessage(xhr.responseJSON, "The operation could not be confirmed.");
            // A definite 400 input validation rejection may be corrected;
            // all stale, permission, malformed and uncertain outcomes
            // require an authoritative reload.
            if (xhr.status === 400 && xhr.responseJSON && xhr.responseJSON.success === false) {
                message($q, text);
                if (operation === "record_no") {
                    resetRadioToSaved($q);
                }
            } else {
                failClosed($q, text);
            }
        }).always(function () {
            page.endRequest(requestName);
            if (!page.isBusy() && !final) {
                updateControls($q);
            }
        });
        return true;
    }

    function confirmApproval(n) {
        const consequence = n === 1
            ? "This is an irreversible stock approval. Question 1 and the shipment assignments will be locked. Manufacturing Questions 2-6 remain governed by their own approval and concession locks."
            : "This is an irreversible manufacturing approval. The manufacturing assessment and shipment assignments will be locked. Question 7 may complete automatically only when its remaining requirements are satisfied.";
        return window.confirm("Internally approve Question " + n + "?\n\n" + consequence);
    }

    function ownConcessionDraftConfirmed($q) {
        const d = concessionDraft($q);
        return !(d.reason || d.concession_number || d.authoriser_email) ||
            window.confirm("Unsubmitted concession details will be discarded when the page reloads. Continue?");
    }

    $questions.each(function () {
        const $q = $(this);
        const n = qNo($q);

        $q.on("change.cr01 input.cr01", ":input", function (event) {
            if (page.isBusy() || this.disabled) return;
            if (event.type === "change" && this.type === "radio" &&
                this.name === "md_calendar_question_" + n && this.value === "no" &&
                (n === 7 ? flag($q, "can-answer-no") : n <= 6 && flag($q, "can-answer"))) {
                if (n !== 7) {
                    window.alert(n === 1
                        ? "Stock shortage: internal approval or stock concession authorisation is required."
                        : "Internal approval or manufacturing concession authorisation is required.");
                }
                if (!send($q, "record_no")) {
                    resetRadioToSaved($q);
                }
                return;
            }
            if (n === 5 && event.type === "change" && this.id === "md-calendar-question-5-adhesive-type") {
                // Never retain a supplementary response from a different adhesive type.
                $q.find('input[name="md_calendar_question_5_matches"], input[name="md_calendar_question_5_side"]')
                    .prop("checked", false);
            }
            updateControls($q);
        });

        find($q, "submit").on("click.cr01", function (event) {
            event.preventDefault();
            if (this.disabled || page.isBusy() || flag($q, "completed")) return;
            if (n <= 6 && flag($q, "can-approve") && find($q, "approval-checkbox").prop("checked")) {
                if (confirmApproval(n)) send($q, "approve_no");
            } else if (n === 5 && flag($q, "can-answer")) {
                const draft = adhesiveDraft($q);
                if (!validAdhesive(draft)) return;
                if (draft.adhesive_matches === "no" || draft.adhesive_side_identified === "no") {
                    window.alert("Internal approval or manufacturing concession authorisation is required.");
                }
                send($q, "submit_answers", draft);
            } else if (n === 8 && flag($q, "can-submit")) {
                const selected = value(find($q, "checker"));
                if (selected && selected === attr($q, "current-user-id")) {
                    send($q, "submit_materials", { checker_user_id: selected });
                }
            } else if (answer($q) === "yes" &&
                (n === 7 ? flag($q, "can-answer-yes") : flag($q, "can-answer"))) {
                send($q, "submit_yes");
            }
        });

        find($q, "undo").on("click.cr01", function (event) {
            event.preventDefault();
            if (this.disabled || page.isBusy() || !flag($q, "can-undo")) return;
            let text = "Undo Question " + n + "?\n\nThe saved response will be archived.";
            if (n < 8) {
                text += " Any dependent Question 7 or Materials Checker confirmation that must be renewed will be invalidated. Existing authorised stock evidence remains protected.";
            }
            if (window.confirm(text)) send($q, "undo");
        });

        if (n === 7) {
            find($q, "add").on("click.cr01", function (event) {
                event.preventDefault();
                if (this.disabled || page.isBusy()) return;
                const draft = concessionDraft($q);
                if (validConcession($q, draft)) send($q, "add_concession", draft);
            });
            $q.on("click.cr01", ".md-calendar-question-7-delete", function (event) {
                event.preventDefault();
                const scope = String($(this).attr("data-scope") || "");
                const id = String($(this).attr("data-concession-id") || "");
                if (this.disabled || page.isBusy() || !validScope(scope) || !id) return;
                if (ownConcessionDraftConfirmed($q) && window.confirm("Withdraw this pending " + scope + " concession? Its evidence will be retained.")) {
                    send($q, "delete_concession", { scope: scope, concession_id: id });
                }
            });
            $q.on("click.cr01", ".md-calendar-question-7-authorise", function (event) {
                event.preventDefault();
                const scope = String($(this).attr("data-scope") || "");
                if (this.disabled || page.isBusy() || !validScope(scope) ||
                    !flag($q, "can-authorise-" + scope + "-concession")) return;
                const text = scope === "stock"
                    ? "Authorise the pending stock concessions for Question 1? This approval is irreversible. Manufacturing is assessed independently."
                    : "Authorise the pending manufacturing concessions for Questions 2-6? This approval is irreversible.";
                if (ownConcessionDraftConfirmed($q) && window.confirm(text)) {
                    send($q, "complete_no", { scope: scope });
                }
            });
        }

        updateControls($q);
    });

    $final.on("click.cr01", function (event) {
        event.preventDefault();
        if (this.disabled || page.isBusy() || !flag($workflow, "can-complete") ||
            !flag($workflow, "questions-complete") || flag($workflow, "section-complete")) return;
        if (window.confirm("Formally save Section 3?\n\nAll eight checks will be validated by the server. Once saved, pre-production is locked.")) {
            send($(), "final_save");
        }
    });
});
