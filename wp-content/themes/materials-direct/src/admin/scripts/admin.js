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
 * Calendar V2
 * Section 3 - Shared Undo controller.
 *
 * Questions 1-8.
 */
jQuery(function ($) {

    const $questions = $(
        '.md-calendar-question-undo'
    );

    if (!$questions.length) {
        return;
    }

    /*
     * Verify the shared Section 3 AJAX configuration.
     */
    if (
        typeof mdCalendarSection3 === 'undefined' ||
        !mdCalendarSection3.ajax_url ||
        !mdCalendarSection3.nonce
    ) {

        $questions.prop('disabled', true);

        console.error(
            'Calendar V2: Undo AJAX configuration is missing.'
        );

        return;
    }

    /*
     * Prevent simultaneous Undo requests.
     */
    let undoRequestPending = false;

    /*
     * Require a page refresh if the outcome
     * of an Undo request cannot be confirmed.
     */
    function requireUndoRefresh(message) {

        window.mdCalendarSection3Page.requireRefresh();

        $('.md-calendar-question-undo')
            .prop('disabled', true);

        window.alert(
            message +
            '\n\nPlease refresh the page before continuing.'
        );
        
    }

    /*
     * Shared Undo button handler.
     */
    $(document).on(
        'click.mdCalendarPreProductionUndo',
        '.md-calendar-question-undo',
        function (event) {

            event.preventDefault();

            const $button = $(this);

            if (
                undoRequestPending ||
                $button.prop('disabled')
            ) {
                return;
            }

            const $question = $button.closest(
                '[data-shipment-id]' +
                '[data-assignment-revision]' +
                '[data-question-no]'
            );

            if (!$question.length) {

                requireUndoRefresh(
                    'The question could not be identified.'
                );

                return;
            }

            /*
             * Retrieve the saved question identifiers.
             *
             * Keep assignment revisions as strings
             * to preserve database integer precision.
             */
            const shipmentId =
                $question.attr('data-shipment-id');

            const assignmentRevision =
                $question.attr('data-assignment-revision');

            const questionNo =
                $question.attr('data-question-no');

            const answerToken =
                $question.attr('data-answer-token');

            const answer =
                $question.attr('data-answer');

            /*
             * Validate the required identifiers.
             */
            if (
                !/^[1-9][0-9]*$/.test(shipmentId || '') ||
                !/^(0|[1-9][0-9]*)$/.test(
                    assignmentRevision || ''
                ) ||
                !/^[1-8]$/.test(questionNo || '') ||
                !/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i.test(
                    answerToken || ''
                )
            ) {

                requireUndoRefresh(
                    'The saved question identifiers could not be validated.'
                );

                return;
            }

            /*
            * Check the server-rendered permissions.
            */
            if (
                $question.attr('data-can-undo') !== '1' ||
                $question.attr('data-approved') !== '0' ||
                !['yes', 'no'].includes(answer) ||
                (
                    questionNo === '8' &&
                    (
                        answer !== 'yes' ||
                        $question.attr('data-completed') !== '1' ||
                        $question.attr('data-error') !== '0' ||
                        !/^[1-9][0-9]*$/.test(
                            $question.attr('data-checker-user-id') || ''
                        )
                    )
                )
            ) {

                requireUndoRefresh(
                    'Undo is no longer available for this question.'
                );

                return;
            }
   
            /*
            * Explain the consequences before
            * requesting the Undo operation.
            */
            let confirmationMessage =
                'Are you sure you want to undo Question ' +
                questionNo +
                '?\n\n' +
                'The saved response will be archived and ' +
                'the question will need to be answered again.';

            /*
            * Questions 1-6 may invalidate
            * both Questions 7 and 8.
            */
            if (Number(questionNo) <= 6) {

                confirmationMessage +=
                    '\n\nAny saved Question 7 response and ' +
                    'associated unsubmitted concessions ' +
                    'will also be invalidated.' +

                    '\n\nAny saved Question 8 Materials Checker ' +
                    'confirmation will also be invalidated.';
            }

            /*
            * Question 7 may invalidate Question 8.
            */
            else if (questionNo === '7') {

                confirmationMessage +=
                    '\n\nAny associated unsubmitted ' +
                    'concessions will also be archived.' +

                    '\n\nAny saved Question 8 Materials Checker ' +
                    'confirmation will also be invalidated.';
            }

            /*
            * Manual Question 8 Undo does not
            * invalidate any earlier questions.
            */
            else if (questionNo === '8') {

                confirmationMessage =
                    'Are you sure you want to undo your ' +
                    'Materials Checker confirmation?' +

                    '\n\nYour original confirmation will be ' +
                    'archived and Question 8 will need to ' +
                    'be completed again.' +

                    '\n\nQuestions 1-7 and any existing ' +
                    'authorisation locks will remain unchanged.';
            }

            /*
            * Previously sent stock shortage emails
            * cannot be recalled.
            */
            if (
                questionNo === '1' &&
                answer === 'no'
            ) {

                confirmationMessage +=
                    '\n\nAny stock shortage email already sent ' +
                    'cannot be recalled. A new negative response ' +
                    'will initiate a new stock shortage notification.';
            }

            /*
            * Previously sent manufacturing concession
            * notifications cannot be recalled.
            */
            if (
                answer === 'no' &&
                questionNo === '7'
            ) {

                confirmationMessage +=

                    '\n\nAny manufacturing concession email already sent ' +

                    'cannot be recalled. A new negative manufacturing ' +

                    'response will initiate a new concession notification.';
            }

            if (!window.confirm(confirmationMessage)) {
                return;
            }

            /*
            * Reserve an exclusive saving request.
            *
            * Warn about unsaved inputs before
            * submitting the Undo operation.
            */
            if (
                !window.mdCalendarSection3Page.beginRequest(
                    'undo-' + questionNo,
                    0,
                    true
                )
            ) {
                return;
            }

            undoRequestPending = true;

            $('.md-calendar-question-undo')
                .prop('disabled', true);
  

            /*
             * Submit the shared Undo request.
             */
            $.ajax({

                url: mdCalendarSection3.ajax_url,

                type: 'POST',

                dataType: 'json',

                timeout: 60000,

                data: {

                    action:
                        'md_calendar_pre_production_undo',

                    nonce:
                        mdCalendarSection3.nonce,

                    shipment_id:
                        shipmentId,

                    assignment_revision:
                        assignmentRevision,

                    question_no:
                        questionNo,

                    answer_token:
                        answerToken
                }

            }).done(function (response) {

                /*
                 * Validate the server response before
                 * reloading the shipment details page.
                 */
                if (
                    !response ||
                    response.success !== true ||
                    !response.data ||
                    String(response.data.shipment_id) !==
                        shipmentId ||
                    response.data.assignment_revision !==
                        assignmentRevision ||
                    String(response.data.question_no) !==
                        questionNo ||
                    response.data.reload_required !== true ||
                    !Array.isArray(
                        response.data.invalidated_questions
                    )
                ) {

                    requireUndoRefresh(
                        'The Undo operation could not be confirmed.'
                    );

                    return;
                }


                /*
                * Validate dependent question invalidation.
                *
                * Questions 1-6 may invalidate Questions 7 and 8.
                * Question 7 may invalidate Question 8 only.
                * Question 8 must not invalidate another question.
                */
                const invalidatedQuestions =
                    response.data.invalidated_questions;

                let allowedInvalidatedQuestions = [];

                if (Number(questionNo) <= 6) {

                    allowedInvalidatedQuestions = [7, 8];

                } else if (questionNo === '7') {

                    allowedInvalidatedQuestions = [8];
                }

                /*
                * Reject unexpected question numbers,
                * excessive entries and duplicate entries.
                */
                if (
                    invalidatedQuestions.length >
                        allowedInvalidatedQuestions.length ||

                    new Set(invalidatedQuestions).size !==
                        invalidatedQuestions.length ||

                    invalidatedQuestions.some(
                        function (number) {

                            return !allowedInvalidatedQuestions.includes(
                                number
                            );
                        }
                    )
                ) {

                    requireUndoRefresh(
                        'The dependent question state could not be confirmed.'
                    );

                    return;
                }


                /*
                 * Reload the server-authoritative state.
                 *
                 * Scroll restoration and unsaved input
                 * protection will be integrated separately.
                 */
               window.mdCalendarSection3Page.reloadPage();

            }).fail(function (xhr) {

                let message =
                    'The Undo operation could not be confirmed.';

                if (
                    xhr.responseJSON &&
                    xhr.responseJSON.data &&
                    typeof xhr.responseJSON.data.message ===
                        'string'
                ) {

                    message =
                        xhr.responseJSON.data.message;
                }

                requireUndoRefresh(message);

            });

        }
    );

});


/*
 * Calendar V2
 * Section 3 - Question 1
 * Pre Production Checks.
 */
jQuery(function ($) {

    const $question = $('#md-calendar-question-1');

    /*
     * Only run on pages containing Question 1.
     */
    if (!$question.length) {
        return;
    }

    /*
     * Verify AJAX configuration.
     */
    if (
        typeof mdCalendarSection3 === 'undefined' ||
        !mdCalendarSection3.ajax_url ||
        !mdCalendarSection3.nonce
    ) {

        console.error(
            'Calendar V2: Section 3 AJAX configuration is missing.'
        );

        $question.find('input, button')
            .prop('disabled', true);

        $('#md-calendar-question-1-message')
            .text('Question configuration is unavailable. Please refresh the page.')
            .show();

        return;
    }

    /*
     * CSS class prefix.
     */
    const cssPrefix =
        'md-calendar-shipments-admin-page__';

    /*
     * Question controls.
     */
    const $radios = $question.find(
        'input[name="md_calendar_question_1"]'
    );

    const $approvalControls = $(
        '#md-calendar-question-1-approval-controls'
    );

    const $approvalCheckbox = $(
        '#md-calendar-question-1-approval-checkbox'
    );

    const $approvalLabel = $(
        '#md-calendar-question-1-approval-label'
    );

    const $submit = $(
        '#md-calendar-question-1-submit'
    );

    const $undo = $(
        '#md-calendar-question-1-undo'
    );

    const $number = $(
        '#md-calendar-question-1-number'
    );

    const $status = $(
        '#md-calendar-question-1-status'
    );

    const $statusIcon = $status.find('i');

    const $message = $(
        '#md-calendar-question-1-message'
    );

    const $notificationWarning = $(
        '#md-calendar-question-1-notification-warning'
    );

    /*
     * Shipment information.
     *
     * Use attr() rather than data() to preserve
     * assignment revisions as exact strings.
     */
    const shipmentId = $question.attr(
        'data-shipment-id'
    );

    const assignmentRevision = $question.attr(
        'data-assignment-revision'
    );

    const questionNo = $question.attr(
        'data-question-no'
    );

    /*
     * Initialise the saved question state.
     */
    let state = {

        answer:
            $question.attr('data-answer') || '',

        answer_token:
            $question.attr('data-answer-token') || '',

        completed:
            $question.attr('data-completed') === '1',

        approved:
            $question.attr('data-approved') === '1'
    };

    /*
     * Initialise current user permissions.
     */
    let permissions = {

        can_answer:
            $question.attr('data-can-answer') === '1',

        can_undo:
            $question.attr('data-can-undo') === '1',

        can_approve:
            $question.attr('data-can-approve') === '1'
    };

    /*
     * Temporary browser state.
     */
    let selectedAnswer = state.answer;

    let approvalChecked = state.approved;

    let requestPending = false;

    let refreshRequired = false;

    /*
     * Display a question message.
     */
    function showMessage(message, type) {

        $message.removeClass(
            cssPrefix + 'message-alert ' +
            cssPrefix + 'message-submitted'
        );

        $message.addClass(
            type === 'success'
                ? cssPrefix + 'message-submitted'
                : cssPrefix + 'message-alert'
        );

        $message.text(message || '');

        $message.toggle(Boolean(message));
    }

    /*
     * Display an email notification warning.
     */
    function showNotificationWarning(message) {

        $notificationWarning.text(
            message || ''
        );

        $notificationWarning.toggle(
            Boolean(message)
        );
    }

    /*
     * Update the question's red/green styling.
     */
    function updateQuestionColour() {

        const colour = state.completed
            ? 'green'
            : 'red';

        $question.removeClass(
            cssPrefix + 'checks-red ' +
            cssPrefix + 'checks-green'
        );

        $question.addClass(
            cssPrefix + 'checks-' + colour
        );

        $number.removeClass(
            cssPrefix + 'checks-number-red ' +
            cssPrefix + 'checks-number-green'
        );

        $number.addClass(
            cssPrefix + 'checks-number-' + colour
        );

        $status.removeClass(
            cssPrefix + 'checks-status-red ' +
            cssPrefix + 'checks-status-green'
        );

        $status.addClass(
            cssPrefix + 'checks-status-' + colour
        );

        $statusIcon.removeClass(
            'fa-circle-check fa-circle-xmark'
        );

        $statusIcon.addClass(
            state.completed
                ? 'fa-circle-check'
                : 'fa-circle-xmark'
        );
    }

    /*
     * Synchronise the HTML data attributes
     * with the latest saved state.
     */
    function updateDataAttributes() {

        $question.attr({

            'data-answer': state.answer,

            'data-answer-token':
                state.answer_token,

            'data-completed':
                state.completed ? '1' : '0',

            'data-approved':
                state.approved ? '1' : '0',

            'data-can-answer':
                permissions.can_answer ? '1' : '0',

            'data-can-undo':
                permissions.can_undo ? '1' : '0',

            'data-can-approve':
                permissions.can_approve ? '1' : '0'
        });
    }

    /*
     * Update all question controls.
     */
    function updateControls() {

        const locked = (
            requestPending ||
            refreshRequired ||
            state.completed
        );

        /*
         * Radio buttons.
         */
        $radios.prop(
            'checked',
            false
        );

        $radios.filter(function () {

            return this.value === selectedAnswer;

        }).prop('checked', true);

        $radios.prop(
            'disabled',
            locked ||
            !permissions.can_answer ||
            state.answer === 'no'
        );

        /*
         * Line Manager approval.
         */
        const showApproval = (
            state.answer === 'no'
        );

        $approvalControls.toggle(
            showApproval
        );

        $approvalCheckbox.prop(
            'checked',
            state.approved || approvalChecked
        );

        const canTickApproval = (
            !locked &&
            permissions.can_approve &&
            showApproval
        );

        $approvalCheckbox.prop(
            'disabled',
            !canTickApproval
        );

        $approvalLabel.toggleClass(
            'disabled',
            !canTickApproval
        );

        /*
        * Undo button.
        *
        * A completed positive response remains
        * eligible for Undo until authorisation locks
        * the assessment.
        */
        const showUndo = (
            permissions.can_undo &&
            ['yes', 'no'].includes(state.answer) &&
            !state.approved
        );

        $undo.toggle(showUndo);

        $undo.prop(
            'disabled',
            requestPending ||
            refreshRequired ||
            !showUndo
        );

        /*
         * Positive answer submission.
         */
        const canSubmitYes = (
            permissions.can_answer &&
            state.answer === '' &&
            selectedAnswer === 'yes'
        );

        /*
         * Negative answer approval.
         */
        const canSubmitApproval = (
            permissions.can_approve &&
            state.answer === 'no' &&
            approvalChecked
        );

        /*
         * Submit button.
         */
        $submit.prop(
            'disabled',
            locked ||
            !(canSubmitYes || canSubmitApproval)
        );

        updateQuestionColour();

        updateDataAttributes();
    }

    /*
     * Require a page refresh when the browser
     * cannot safely determine the latest state.
     */
    function requireRefresh(message) {

        window.mdCalendarSection3Page.requireRefresh();

        refreshRequired = true;

        showMessage(
            message + ' Please refresh the page before continuing.',
            'error'
        );

        updateControls();
    }

    /*
     * Validate the AJAX success response.
     */
    function validResponse(data, operation) {

        if (
            !data ||
            String(data.shipment_id) !== shipmentId ||
            String(data.assignment_revision) !== assignmentRevision ||
            String(data.question_no) !== questionNo ||
            data.operation !== operation ||
            !data.state ||
            !data.permissions
        ) {
            return false;
        }

        const savedState = data.state;

        const savedPermissions = data.permissions;

        if (
            !['', 'yes', 'no'].includes(savedState.answer) ||
            typeof savedState.answer_token !== 'string' ||
            typeof savedState.completed !== 'boolean' ||
            typeof savedState.approved !== 'boolean' ||
            typeof savedState.approval_required !== 'boolean' ||
            typeof savedPermissions.can_answer !== 'boolean' ||
            typeof savedPermissions.can_undo !== 'boolean' ||
            typeof savedPermissions.can_approve !== 'boolean'
        ) {
            return false;
        }

        if (
            !/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i
                .test(savedState.answer_token)
        ) {
            return false;
        }

        /*
         * Verify the expected operation result.
         */
        switch (operation) {

            case 'submit_yes':

                return (
                    savedState.answer === 'yes' &&
                    savedState.completed &&
                    !savedState.approved &&
                    !savedState.approval_required
                );

            case 'record_no':

                return (
                    savedState.answer === 'no' &&
                    !savedState.completed &&
                    !savedState.approved &&
                    savedState.approval_required
                );

            case 'approve_no':

                return (
                    savedState.answer === 'no' &&
                    savedState.completed &&
                    savedState.approved &&
                    savedState.approval_required
                );


            default:

                return false;
        }
    }

    /*
     * Shared AJAX request.
     */
    function saveQuestion(operation) {

        if (
            requestPending ||
            refreshRequired ||
            state.completed
        ) {
            return;
        }

   
        /*
        * Reserve an exclusive saving request.
        */
        const requestName =
            'question-' + questionNo;

        if (
            !window.mdCalendarSection3Page.beginRequest(
                requestName,
                questionNo,
                true
            )
        ) {

            selectedAnswer = state.answer;

            updateControls();

            return;
        }

        requestPending = true;

        updateControls();

        showMessage(
            'Saving question...',
            'warning'
        );


        $.ajax({

            url: mdCalendarSection3.ajax_url,

            type: 'POST',

            dataType: 'json',

            timeout: 60000,

            data: {

                action:
                    'md_calendar_standard_check_save',

                nonce:
                    mdCalendarSection3.nonce,

                shipment_id:
                    shipmentId,

                assignment_revision:
                    assignmentRevision,

                question_no:
                    questionNo,

                operation:
                    operation,

                answer_token:
                    state.answer_token
            }

        }).done(function (response) {

            /*
             * Verify successful response.
             */
            if (
                !response ||
                response.success !== true ||
                !validResponse(response.data, operation)
            ) {

                requireRefresh(
                    'The saved question state could not be confirmed.'
                );

                return;
            }

            const data = response.data;

            /*
             * Update local state only after
             * successful database confirmation.
             */
            state = {

                answer:
                    data.state.answer,

                answer_token:
                    data.state.answer_token,

                completed:
                    data.state.completed,

                approved:
                    data.state.approved
            };

            permissions = {

                can_answer:
                    data.permissions.can_answer,

                can_undo:
                    data.permissions.can_undo,

                can_approve:
                    data.permissions.can_approve
            };

            selectedAnswer = state.answer;

            approvalChecked = state.approved;

            /*
             * Display the operation result.
             */
            showMessage(

                typeof data.message === 'string'
                    ? data.message
                    : 'Question successfully updated.',

                state.completed
                    ? 'success'
                    : 'warning'
            );

            /*
             * Update email notification warnings
             * only when a negative answer is recorded.
             *
             * Preserve existing warnings when
             * approving or resetting the question.
             */
            if (operation === 'record_no') {

                showNotificationWarning(
                    typeof data.notification_warning === 'string'
                        ? data.notification_warning
                        : ''
                );
            }

            /*
            * Reload the server-authoritative workflow state.
            *
            * A saved response may change the permissions
            * of other questions.
            *
            * Internal approval may additionally lock the
            * assessment and both shipment assignments.
            */
            refreshRequired = true;

            updateControls();

            window.mdCalendarSection3Page.reloadPage();

        }).fail(function (xhr, textStatus) {

            let errorMessage =
                'Unable to save the question.';

            if (
                xhr.responseJSON &&
                xhr.responseJSON.data &&
                typeof xhr.responseJSON.data.message === 'string'
            ) {

                errorMessage =
                    xhr.responseJSON.data.message;
            }

            /*
             * The saved state may have changed
             * or the request outcome may be uncertain.
             */
            if (
                xhr.status === 403 ||
                xhr.status === 404 ||
                xhr.status === 409 ||
                xhr.status >= 500 ||
                xhr.status === 0 ||
                textStatus === 'timeout' ||
                textStatus === 'parsererror'
            ) {

                requireRefresh(
                    errorMessage
                );

                return;
            }

            /*
             * Restore the last confirmed state.
             */
            selectedAnswer = state.answer;

            approvalChecked = state.approved;

            showMessage(
                errorMessage,
                'error'
            );

        }).always(function () {

            requestPending = false;

            window.mdCalendarSection3Page.endRequest(
                requestName
            );

            updateControls();
        });
    }

    /*
     * Yes/No radio button selection.
     */
    $radios.on('change', function () {

        if (
            requestPending ||
            refreshRequired ||
            state.completed ||
            !permissions.can_answer
        ) {

            updateControls();

            return;
        }

        selectedAnswer = this.value;

        /*
         * Yes:
         * Enable Submit but do not save yet.
         */
        if (selectedAnswer === 'yes') {

            showMessage(
                '',
                'warning'
            );

            updateControls();

            return;
        }

        /*
        * No:
        * Inform the Operator that Line Manager
        * approval is required.
        *
        * Once acknowledged, immediately save
        * the negative answer.
        *
        * PHP will reserve and send the
        * stock shortage notification.
        */
        if (selectedAnswer === 'no') {

            window.alert(
                'Line Manager approval is required before this question can be completed.'
            );

            saveQuestion(
                'record_no'
            );
        }
    });

    /*
     * Line Manager approval checkbox.
     */
    $approvalCheckbox.on('change', function () {

        if (
            requestPending ||
            refreshRequired ||
            state.completed ||
            !permissions.can_approve
        ) {

            updateControls();

            return;
        }

        approvalChecked = this.checked;

        updateControls();
    });

    /*
     * Submit button.
     */
    $submit.on('click', function (event) {

        event.preventDefault();

        if (
            requestPending ||
            refreshRequired ||
            state.completed
        ) {
            return;
        }

        /*
         * Operator submits Yes.
         */
        if (
            permissions.can_answer &&
            state.answer === '' &&
            selectedAnswer === 'yes'
        ) {

            saveQuestion(
                'submit_yes'
            );

            return;
        }

        /*
        * Superadmin submits irreversible
        * internal stock shortage approval.
        */
        if (
            permissions.can_approve &&
            state.answer === 'no' &&
            approvalChecked
        ) {

            const confirmed = window.confirm(

                'Are you sure you want to approve Question 1?\n\n' +

                'This approval is irreversible.\n\n' +

                'Questions 1-6 will be locked against further ' +
                'Operator amendments and Undo operations.\n\n' +

                'The Operator and Machine assignments will ' +
                'also become locked.'
            );

            if (!confirmed) {
                return;
            }

            saveQuestion(
                'approve_no'
            );
        }
    });



    /*
     * Initialise the question on page load.
     */
    updateControls();

}); 




/*
 * Calendar V2
 * Section 3 - Standard Pre Production Checks.
 *
 * Questions 2, 3, 4 and 6.
 *
 * Question 1 retains its independent controller.
 */
jQuery(function ($) {

    const $questions = $('.md-calendar-standard-question');

    /*
     * Only run on pages containing standard questions.
     */
    if (!$questions.length) {
        return;
    }

    /*
     * Initialise each question independently.
     */
    $questions.each(function () {

        const $question = $(this);

        const cssPrefix =
            'md-calendar-shipments-admin-page__';

        /*
         * Shipment and question information.
         *
         * Preserve assignment revisions as strings.
         */
        const shipmentId = $question.attr(
            'data-shipment-id'
        );

        const assignmentRevision = $question.attr(
            'data-assignment-revision'
        );

        const questionNo = $question.attr(
            'data-question-no'
        );

        const questionId =
            'md-calendar-question-' + questionNo;

        /*
         * Restrict this controller to the four
         * additional standard questions.
         */
        if (!['2', '3', '4', '6'].includes(questionNo)) {

            $question.find('input, button')
                .prop('disabled', true);

            console.error(
                'Calendar V2: Invalid standard question number.'
            );

            return;
        }

        /*
         * Retrieve controls within this question only.
         */
        const $radios = $question.find(
            'input[name="md_calendar_question_' +
            questionNo + '"]'
        );

        const $approvalControls = $question.find(
            '#' + questionId + '-approval-controls'
        );

        const $approvalCheckbox = $question.find(
            '#' + questionId + '-approval-checkbox'
        );

        const $approvalLabel = $question.find(
            '#' + questionId + '-approval-label'
        );

        const $submit = $question.find(
            '#' + questionId + '-submit'
        );

        const $undo = $question.find(
            '#' + questionId + '-undo'
        );

        const $number = $question.find(
            '#' + questionId + '-number'
        );

        const $status = $question.find(
            '#' + questionId + '-status'
        );

        const $statusIcon = $status.find('i');

        const $message = $question.find(
            '#' + questionId + '-message'
        );

        const $advisory = $question.find(
            '#' + questionId + '-advisory'
        );

        /*
         * Verify AJAX configuration.
         */
        if (
            typeof mdCalendarSection3 === 'undefined' ||
            !mdCalendarSection3.ajax_url ||
            !mdCalendarSection3.nonce
        ) {

            console.error(
                'Calendar V2: Section 3 AJAX configuration is missing.'
            );

            $question.find('input, button')
                .prop('disabled', true);

            $message.text(
                'Question configuration is unavailable. Please refresh the page.'
            ).show();

            return;
        }

        /*
         * Verify that the required controls exist.
         */
        if (
            $radios.length !== 2 ||
            $approvalControls.length !== 1 ||
            $approvalCheckbox.length !== 1 ||
            $approvalLabel.length !== 1 ||
            $submit.length !== 1 ||
            $undo.length !== 1 ||
            $number.length !== 1 ||
            $status.length !== 1 ||
            $statusIcon.length !== 1 ||
            $message.length !== 1 ||
            $advisory.length !== 1
        ) {

            $question.find('input, button')
                .prop('disabled', true);

            $message.text(
                'Question controls are unavailable. Please refresh the page.'
            ).show();

            console.error(
                'Calendar V2: Missing controls for Question ' +
                questionNo
            );

            return;
        }

        /*
         * Do not initialise a question if PHP has
         * detected invalid saved database data.
         *
         * Preserve the original PHP error message.
         */
        if ($question.attr('data-error') === '1') {

            $question.find('input, button')
                .prop('disabled', true);

            return;
        }

        /*
         * Initialise saved question state.
         */
        let state = {

            answer:
                $question.attr('data-answer') || '',

            answer_token:
                $question.attr('data-answer-token') || '',

            completed:
                $question.attr('data-completed') === '1',

            approved:
                $question.attr('data-approved') === '1',

            approval_method:
                $question.attr('data-approval-method') || '',

            completion_method:
                $question.attr('data-completion-method') || ''
        };

        /*
         * Initialise current user permissions.
         */
        let permissions = {

            can_answer:
                $question.attr('data-can-answer') === '1',

            can_undo:
                $question.attr('data-can-undo') === '1',

            can_approve:
                $question.attr('data-can-approve') === '1'
        };

        /*
         * Independent temporary browser state.
         */
        let selectedAnswer = state.answer;

        let approvalChecked = state.approved;

        let requestPending = false;

        let refreshRequired = false;

        /*
         * Display a question message.
         */
        function showMessage(message, type) {

            $message.removeClass(
                cssPrefix + 'message-alert ' +
                cssPrefix + 'message-submitted'
            );

            $message.addClass(
                type === 'success'
                    ? cssPrefix + 'message-submitted'
                    : cssPrefix + 'message-alert'
            );

            $message.text(message || '');

            $message.toggle(Boolean(message));
        }

        /*
         * Update the question's red/green styling.
         */
        function updateQuestionColour() {

            const colour = state.completed
                ? 'green'
                : 'red';

            $question.removeClass(
                cssPrefix + 'checks-red ' +
                cssPrefix + 'checks-green'
            );

            $question.addClass(
                cssPrefix + 'checks-' + colour
            );

            $number.removeClass(
                cssPrefix + 'checks-number-red ' +
                cssPrefix + 'checks-number-green'
            );

            $number.addClass(
                cssPrefix + 'checks-number-' + colour
            );

            $status.removeClass(
                cssPrefix + 'checks-status-red ' +
                cssPrefix + 'checks-status-green'
            );

            $status.addClass(
                cssPrefix + 'checks-status-' + colour
            );

            $statusIcon.removeClass(
                'fa-circle-check fa-circle-xmark'
            );

            $statusIcon.addClass(
                state.completed
                    ? 'fa-circle-check'
                    : 'fa-circle-xmark'
            );

            /*
             * Hide advisory information once the
             * question has been completed.
             */
            $advisory.toggle(!state.completed);
        }

        /*
         * Synchronise the HTML data attributes
         * with the latest saved state.
         */
        function updateDataAttributes() {

            $question.attr({

                'data-answer': state.answer,

                'data-answer-token':
                    state.answer_token,

                'data-completed':
                    state.completed ? '1' : '0',

                'data-approved':
                    state.approved ? '1' : '0',

                'data-approval-method':
                    state.approval_method,

                'data-completion-method':
                    state.completion_method,    

                'data-can-answer':
                    permissions.can_answer ? '1' : '0',

                'data-can-undo':
                    permissions.can_undo ? '1' : '0',

                'data-can-approve':
                    permissions.can_approve ? '1' : '0'
            });
        }

        /*
         * Update all question controls.
         */
        function updateControls() {

            const locked = (
                requestPending ||
                refreshRequired ||
                state.completed
            );

            /*
             * Radio buttons.
             */
            $radios.prop('checked', false);

            $radios.filter(function () {

                return this.value === selectedAnswer;

            }).prop('checked', true);

            $radios.prop(
                'disabled',
                locked ||
                !permissions.can_answer ||
                state.answer === 'no'
            );

            /*
            * Internal Superadmin approval.
            *
            * Customer concession authorisation
            * must not display an internal approval.
            */
            const showApproval = (
                state.answer === 'no' &&
                state.approval_method !== 'customer_concession'
            );

            $approvalControls.toggle(
                showApproval
            );

            $approvalCheckbox.prop(
                'checked',
                showApproval &&
                (
                    state.completed
                        ? (
                            state.approved &&
                            state.approval_method === 'internal'
                        )
                        : approvalChecked
                )
            );

            const canTickApproval = (
                !locked &&
                permissions.can_approve &&
                showApproval
            );

            $approvalCheckbox.prop(
                'disabled',
                !canTickApproval
            );

            $approvalLabel.toggleClass(
                'disabled',
                !canTickApproval
            );

            /*
            * Undo button.
            *
            * Both positive and negative saved responses
            * remain eligible for Undo until an irreversible
            * authorisation lock occurs.
            */
            const showUndo = (
                permissions.can_undo &&
                ['yes', 'no'].includes(state.answer) &&
                !state.approved
            );

            $undo.toggle(showUndo);

            $undo.prop(
                'disabled',
                requestPending ||
                refreshRequired ||
                !showUndo
            );

            /*
             * Positive answer submission.
             */
            const canSubmitYes = (
                permissions.can_answer &&
                state.answer === '' &&
                selectedAnswer === 'yes'
            );

            /*
             * Negative answer approval.
             */
            const canSubmitApproval = (
                permissions.can_approve &&
                state.answer === 'no' &&
                approvalChecked
            );

            /*
             * Submit button.
             */
            $submit.prop(
                'disabled',
                locked ||
                !(canSubmitYes || canSubmitApproval)
            );

            updateQuestionColour();

            updateDataAttributes();
        }

        /*
         * Require a page refresh when the browser
         * cannot safely determine the latest state.
         */
        function requireRefresh(message) {

            window.mdCalendarSection3Page.requireRefresh();

            refreshRequired = true;

            showMessage(
                message +
                ' Please refresh the page before continuing.',
                'error'
            );

            updateControls();
        }

        /*
         * Validate the AJAX success response.
         */
        function validResponse(data, operation) {

            if (
                !data ||
                String(data.shipment_id) !== shipmentId ||
                String(data.assignment_revision) !== assignmentRevision ||
                String(data.question_no) !== questionNo ||
                data.operation !== operation ||
                !data.state ||
                !data.permissions
            ) {
                return false;
            }

            const savedState = data.state;

            const savedPermissions = data.permissions;

            if (
                !['', 'yes', 'no'].includes(savedState.answer) ||
                typeof savedState.answer_token !== 'string' ||
                typeof savedState.completed !== 'boolean' ||
                typeof savedState.approved !== 'boolean' ||
                typeof savedState.approval_required !== 'boolean' ||
                typeof savedPermissions.can_answer !== 'boolean' ||
                typeof savedPermissions.can_undo !== 'boolean' ||
                typeof savedPermissions.can_approve !== 'boolean'
            ) {
                return false;
            }

            /*
             * Validate the saved answer token.
             */
            if (
                !/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i
                    .test(savedState.answer_token)
            ) {
                return false;
            }

            /*
             * Verify the expected operation result.
             */
            switch (operation) {

                case 'submit_yes':

                    return (
                        savedState.answer === 'yes' &&
                        savedState.completed &&
                        !savedState.approved &&
                        !savedState.approval_required
                    );

                case 'record_no':

                    return (
                        savedState.answer === 'no' &&
                        !savedState.completed &&
                        !savedState.approved &&
                        savedState.approval_required
                    );

                case 'approve_no':

                    return (
                        savedState.answer === 'no' &&
                        savedState.completed &&
                        savedState.approved &&
                        savedState.approval_required
                    );


                default:

                    return false;
            }
        }

        /*
         * Shared AJAX request.
         */
        function saveQuestion(operation) {

            if (
                requestPending ||
                refreshRequired ||
                state.completed
            ) {
                return;
            }


            /*
            * Reserve an exclusive saving request.
            */
            const requestName =
                'question-' + questionNo;

            if (
                !window.mdCalendarSection3Page.beginRequest(
                    requestName,
                    questionNo,
                    true
                )
            ) {

                selectedAnswer = state.answer;

                updateControls();

                return;
            }

            requestPending = true;

            updateControls();

            showMessage(
                'Saving question...',
                'warning'
            );


            $.ajax({

                url: mdCalendarSection3.ajax_url,

                type: 'POST',

                dataType: 'json',

                timeout: 60000,

                data: {

                    action:
                        'md_calendar_standard_check_save',

                    nonce:
                        mdCalendarSection3.nonce,

                    shipment_id:
                        shipmentId,

                    assignment_revision:
                        assignmentRevision,

                    question_no:
                        questionNo,

                    operation:
                        operation,

                    answer_token:
                        state.answer_token
                }

            }).done(function (response) {

                /*
                 * Verify successful response.
                 */
                if (
                    !response ||
                    response.success !== true ||
                    !validResponse(response.data, operation)
                ) {

                    requireRefresh(
                        'The saved question state could not be confirmed.'
                    );

                    return;
                }

                const data = response.data;

                /*
                 * Update local state only after
                 * successful database confirmation.
                 */
                state = {

                    answer:
                        data.state.answer,

                    answer_token:
                        data.state.answer_token,

                    completed:
                        data.state.completed,

                    approved:
                        data.state.approved,
                    
                    approval_method:
                        data.state.approval_method || '',

                    completion_method:
                        data.state.completion_method || ''    
                };

                permissions = {

                    can_answer:
                        data.permissions.can_answer,

                    can_undo:
                        data.permissions.can_undo,

                    can_approve:
                        data.permissions.can_approve
                };

                selectedAnswer = state.answer;

                approvalChecked = state.approved;

                /*
                 * Display the operation result.
                 */
                showMessage(

                    typeof data.message === 'string'
                        ? data.message
                        : 'Question successfully updated.',

                    state.completed
                        ? 'success'
                        : 'warning'
                );

                /*
                * Reload the server-authoritative workflow state.
                *
                * Saving a response may change the permissions
                * of other questions.
                *
                * Internal approval may also automatically
                * complete Question 7 and lock the assessment
                * and shipment assignments.
                */
                refreshRequired = true;

                updateControls();

                window.mdCalendarSection3Page.reloadPage();

            }).fail(function (xhr, textStatus) {

                let errorMessage =
                    'Unable to save the question.';

                if (
                    xhr.responseJSON &&
                    xhr.responseJSON.data &&
                    typeof xhr.responseJSON.data.message === 'string'
                ) {

                    errorMessage =
                        xhr.responseJSON.data.message;
                }

                /*
                 * The saved state may have changed
                 * or the request outcome may be uncertain.
                 */
                if (
                    xhr.status === 403 ||
                    xhr.status === 404 ||
                    xhr.status === 409 ||
                    xhr.status >= 500 ||
                    xhr.status === 0 ||
                    textStatus === 'timeout' ||
                    textStatus === 'parsererror'
                ) {

                    requireRefresh(errorMessage);

                    return;
                }

                /*
                 * Restore the last confirmed state.
                 */
                selectedAnswer = state.answer;

                approvalChecked = state.approved;

                showMessage(
                    errorMessage,
                    'error'
                );

            }).always(function () {

                requestPending = false;

                window.mdCalendarSection3Page.endRequest(
                    requestName
                );

                updateControls();
            });
        }

        /*
         * Yes/No radio button selection.
         */
        $radios.on('change', function () {

            if (
                requestPending ||
                refreshRequired ||
                state.completed ||
                !permissions.can_answer ||
                state.answer !== ''
            ) {

                updateControls();

                return;
            }

            selectedAnswer = this.value;

            /*
             * Yes:
             * Enable Submit but do not save yet.
             */
            if (selectedAnswer === 'yes') {

                showMessage('', 'warning');

                updateControls();

                return;
            }

            /*
             * No:
             * Inform the Operator that Line Manager
             * approval is required.
             *
             * Once acknowledged, immediately save
             * the negative answer.
             *
             * No stock shortage email is generated
             * for these standard questions.
             */
            if (selectedAnswer === 'no') {

            window.alert(
                'Superadmin authorisation is required before ' +
                'this question can be completed.\n\n' +

                'The negative response may be resolved through ' +
                'internal approval or customer concession ' +
                'authorisation in Question 7.'
            );

                saveQuestion('record_no');
            }
        });

        /*
         * Line Manager approval checkbox.
         */
        $approvalCheckbox.on('change', function () {

            if (
                requestPending ||
                refreshRequired ||
                state.completed ||
                !permissions.can_approve ||
                state.answer !== 'no'
            ) {

                updateControls();

                return;
            }

            approvalChecked = this.checked;

            updateControls();
        });

        /*
         * Submit button.
         */
        $submit.on('click', function (event) {

            event.preventDefault();

            if (
                requestPending ||
                refreshRequired ||
                state.completed
            ) {
                return;
            }

            /*
             * Operator submits Yes.
             */
            if (
                permissions.can_answer &&
                state.answer === '' &&
                selectedAnswer === 'yes'
            ) {

                saveQuestion('submit_yes');

                return;
            }

            /*
            * Superadmin submits irreversible
            * internal approval.
            */
            if (
                permissions.can_approve &&
                state.answer === 'no' &&
                approvalChecked
            ) {

                const confirmed = window.confirm(

                    'Are you sure you want to internally approve ' +
                    'Question ' + questionNo + '?\n\n' +

                    'This approval is irreversible.\n\n' +

                    'Questions 1-6 will be locked against further ' +
                    'Operator amendments and Undo operations.\n\n' +

                    'The Operator and Machine assignments will ' +
                    'also become locked.\n\n' +

                    'Question 7 may automatically complete if ' +
                    'all remaining approval requirements have ' +
                    'been satisfied.'
                );

                if (!confirmed) {
                    return;
                }

                saveQuestion('approve_no');
            }
        });


        /*
         * Initialise this question on page load.
         */
        updateControls();

    });

});





/*
 * Calendar V2
 * Section 3 - Question 5
 * Adhesive pre-production checks.
 */
jQuery(document).ready(function ($) {

    const $question = $('#md-calendar-question-5');

    if (!$question.length) {
        return;
    }

    /*
     * Question controls.
     */
    const $number = $question.find(
        '#md-calendar-question-5-number'
    );

    const $adhesive = $question.find(
        '#md-calendar-question-5-adhesive-type'
    );

    const $matches = $question.find(
        '#md-calendar-question-5-matches'
    );

    const $side = $question.find(
        '#md-calendar-question-5-side'
    );

    const $matchesRadios = $question.find(
        'input[name="md_calendar_question_5_matches"]'
    );

    const $sideRadios = $question.find(
        'input[name="md_calendar_question_5_side"]'
    );

    const $approval = $question.find(
        '#md-calendar-question-5-approval'
    );

    const $approvalControls = $question.find(
        '#md-calendar-question-5-approval-controls'
    );

    const $approvalLabel = $question.find(
        '#md-calendar-question-5-approval-label'
    );

    const $approvalCheckbox = $question.find(
        '#md-calendar-question-5-approval-checkbox'
    );

    const $matchesAdvisory = $question.find(
        '#md-calendar-question-5-matches-advisory'
    );

    const $sideAdvisory = $question.find(
        '#md-calendar-question-5-side-advisory'
    );

    const $message = $question.find(
        '#md-calendar-question-5-message'
    );

    const $undo = $question.find(
        '#md-calendar-question-5-undo'
    );

    const $submit = $question.find(
        '#md-calendar-question-5-submit'
    );

    const $status = $question.find(
        '#md-calendar-question-5-status'
    );

    const $statusIcon = $status.find('i');

    /*
     * Existing CSS class prefix.
     */
    const cssPrefix =
        'md-calendar-shipments-admin-page__';

    /*
     * Display a status or error message.
     */
    function showMessage(message, completed = false) {

        $message
            .removeClass(
                cssPrefix + 'message-alert ' +
                cssPrefix + 'message-submitted'
            )
            .addClass(
                completed
                    ? cssPrefix + 'message-submitted'
                    : cssPrefix + 'message-alert'
            )
            .text(message || '')
            .toggle(Boolean(message));
    }

    /*
     * Fail closed if the HTML template
     * or AJAX configuration is incomplete.
     */
    const requiredControls = [

        $number,
        $adhesive,
        $matches,
        $side,
        $approval,
        $approvalControls,
        $approvalLabel,
        $approvalCheckbox,
        $matchesAdvisory,
        $sideAdvisory,
        $message,
        $undo,
        $submit,
        $status,
        $statusIcon

    ];

    const invalidControls = requiredControls.some(
        function ($control) {

            return $control.length !== 1;
        }
    );

    if (
        invalidControls ||
        $matchesRadios.length !== 2 ||
        $sideRadios.length !== 2 ||
        typeof mdCalendarSection3 === 'undefined' ||
        !mdCalendarSection3.ajax_url ||
        !mdCalendarSection3.nonce
    ) {

        $question
            .find('input, select, button')
            .prop('disabled', true);

        showMessage(
            'Unable to initialise Question 5. Please refresh the page.'
        );

        return;
    }

    /*
     * Do not initialise an invalid saved state.
     */
    if ($question.attr('data-error') === '1') {

        $question
            .find('input, select, button')
            .prop('disabled', true);

        return;
    }

    /*
     * Shipment information.
     *
     * Keep assignment revision as a string.
     */
    const shipmentId =
        $question.attr('data-shipment-id');

    const assignmentRevision =
        $question.attr('data-assignment-revision');

    if (
        !/^[1-9][0-9]*$/.test(shipmentId || '') ||
        !/^(0|[1-9][0-9]{0,19})$/.test(
            assignmentRevision || ''
        ) ||
        $question.attr('data-question-no') !== '5'
    ) {

        $question
            .find('input, select, button')
            .prop('disabled', true);

        showMessage(
            'Invalid shipment information. Please refresh the page.'
        );

        return;
    }

    /*
     * Confirmed database state.
     */
    let state = {

        answer:
            $question.attr('data-answer') || '',

        answer_token:
            $question.attr('data-answer-token') || '',

        adhesive_type:
            $question.attr('data-adhesive-type') || '',

        adhesive_matches:
            $question.attr('data-adhesive-matches') || null,

        adhesive_side_identified:
            $question.attr('data-adhesive-side-identified') || null,

        approval_required:
            $question.attr('data-answer') === 'no',

        completed:
            $question.attr('data-completed') === '1',

        approved:
            $question.attr('data-approved') === '1',

        approval_method:
            $question.attr('data-approval-method') || '',

        completion_method:
            $question.attr('data-completion-method') || ''

    };

    /*
     * Server-confirmed user permissions.
     */
    let permissions = {

        can_answer:
            $question.attr('data-can-answer') === '1',

        can_undo:
            $question.attr('data-can-undo') === '1',

        can_approve:
            $question.attr('data-can-approve') === '1'

    };

    /*
     * Temporary selections.
     *
     * These are not saved until PHP confirms
     * a successful AJAX request.
     */
    let selectedAdhesive = state.adhesive_type;

    let selectedMatches = state.adhesive_matches;

    let selectedSide = state.adhesive_side_identified;

    let approvalChecked = state.approved;

    let requestPending = false;

    let refreshRequired = false;

    /*
     * Validate the temporary adhesive configuration.
     *
     * PHP performs its own independent validation.
     */
    function validSelection(
        adhesive,
        matches,
        side
    ) {

        const validAnswers = ['yes', 'no'];

        if (adhesive === 'a0') {

            return matches === null &&
                side === null;
        }

        if (adhesive === 'a1') {

            return validAnswers.includes(matches) &&
                validAnswers.includes(side);
        }

        if (adhesive === 'a2') {

            return validAnswers.includes(matches) &&
                side === null;
        }

        return false;
    }

    /*
     * Calculate whether a temporary response
     * contains any applicable negative answers.
     */
    function hasNegativeAnswer() {

        return selectedMatches === 'no' ||
            selectedSide === 'no';
    }

    /*
     * Update question colour and status icon.
     */
    function updateQuestionColour() {

        const colour = state.completed
            ? 'green'
            : 'red';

        $question
            .removeClass(
                cssPrefix + 'checks-red ' +
                cssPrefix + 'checks-green'
            )
            .addClass(
                cssPrefix + 'checks-' + colour
            );

        $number
            .removeClass(
                cssPrefix + 'checks-number-red ' +
                cssPrefix + 'checks-number-green'
            )
            .addClass(
                cssPrefix + 'checks-number-' + colour
            );

        $status
            .removeClass(
                cssPrefix + 'checks-status-red ' +
                cssPrefix + 'checks-status-green'
            )
            .addClass(
                cssPrefix + 'checks-status-' + colour
            );

        $statusIcon
            .removeClass(
                'fa-circle-check fa-circle-xmark'
            )
            .addClass(
                state.completed
                    ? 'fa-circle-check'
                    : 'fa-circle-xmark'
            );
    }

    /*
     * Update HTML data attributes using
     * confirmed database state only.
     */
    function updateDataAttributes() {

        $question.attr({

            'data-answer':
                state.answer,

            'data-answer-token':
                state.answer_token,

            'data-adhesive-type':
                state.adhesive_type,

            'data-adhesive-matches':
                state.adhesive_matches || '',

            'data-adhesive-side-identified':
                state.adhesive_side_identified || '',

            'data-completed':
                state.completed ? '1' : '0',

            'data-approved':
                state.approved ? '1' : '0',

            'data-approval-method':
                state.approval_method,

            'data-completion-method':
                state.completion_method,

            'data-can-answer':
                permissions.can_answer ? '1' : '0',

            'data-can-undo':
                permissions.can_undo ? '1' : '0',

            'data-can-approve':
                permissions.can_approve ? '1' : '0'

        });
    }

    /*
     * Restore selections from the last
     * confirmed database state.
     */
    function restoreSavedSelections() {

        selectedAdhesive =
            state.adhesive_type;

        selectedMatches =
            state.adhesive_matches;

        selectedSide =
            state.adhesive_side_identified;

        approvalChecked =
            state.approved;
    }

    /*
     * Update all question controls.
     */
    function updateControls() {

        const locked =
            requestPending ||
            refreshRequired ||
            state.completed;

        const canAnswer =
            !locked &&
            permissions.can_answer &&
            state.answer === '';

        const pendingApproval =
            state.answer === 'no' &&
            !state.approved &&
            !state.completed;

        const canApprove =
            !locked &&
            pendingApproval &&
            permissions.can_approve;

        const canUndo =
            !requestPending &&
            !refreshRequired &&
            permissions.can_undo &&
            ['yes', 'no'].includes(state.answer) &&
            !state.approved;

        /*
         * Supplementary question visibility.
         */
        const showMatches =
            selectedAdhesive === 'a1' ||
            selectedAdhesive === 'a2';

        const showSide =
            selectedAdhesive === 'a1';

        $matches.toggle(showMatches);

        $side.toggle(showSide);

        /*
         * Advisory visibility.
         */
        $matchesAdvisory.toggle(
            showMatches && !state.completed
        );

        $sideAdvisory.toggle(
            showSide && !state.completed
        );

        /*
         * Adhesive dropdown.
         */
        $adhesive
            .val(selectedAdhesive)
            .prop('disabled', !canAnswer);

        /*
         * Supplementary Question A.
         */
        $matchesRadios
            .prop('checked', false)
            .prop(
                'disabled',
                !canAnswer || !showMatches
            );

        $matchesRadios.filter(function () {

            return this.value === selectedMatches;

        }).prop('checked', true);

        /*
         * Supplementary Question B.
         */
        $sideRadios
            .prop('checked', false)
            .prop(
                'disabled',
                !canAnswer || !showSide
            );

        $sideRadios.filter(function () {

            return this.value === selectedSide;

        }).prop('checked', true);


        /*
        * Internal Superadmin approval controls.
        *
        * Customer concession authorisation
        * must not display an internal approval.
        */
        const showApproval = (
            state.answer === 'no' &&
            state.approval_method !== 'customer_concession'
        );

        $approval.toggle(
            showApproval
        );

        $approvalLabel.toggleClass(
            'disabled',
            !canApprove || !showApproval
        );

        $approvalCheckbox
            .prop(
                'checked',
                showApproval &&
                (
                    state.completed
                        ? (
                            state.approved &&
                            state.approval_method === 'internal'
                        )
                        : approvalChecked
                )
            )
            .prop(
                'disabled',
                !canApprove || !showApproval
            );


        /*
        * Undo button.
        *
        * Positive and negative saved adhesive
        * responses remain eligible for Undo
        * until irreversible authorisation.
        */
        $undo
            .toggle(
                permissions.can_undo &&
                ['yes', 'no'].includes(state.answer) &&
                !state.approved &&
                !refreshRequired
            )
            .prop(
                'disabled',
                !canUndo
            );

        /*
         * Submit button.
         */
        const canSubmitAnswers =
            canAnswer &&
            validSelection(
                selectedAdhesive,
                selectedMatches,
                selectedSide
            );

        const canSubmitApproval =
            canApprove &&
            approvalChecked;

        $submit.prop(
            'disabled',
            !(canSubmitAnswers || canSubmitApproval)
        );
    }

    /*
     * Validate the server response before
     * updating any confirmed browser state.
     */
    function validResponse(
        data,
        operation,
        submitted
    ) {

        if (
            !data ||
            String(data.shipment_id) !== shipmentId ||
            data.assignment_revision !== assignmentRevision ||
            data.question_no !== 5 ||
            data.operation !== operation ||
            typeof data.message !== 'string' ||
            !data.state ||
            !data.permissions
        ) {

            return false;
        }

        const saved = data.state;

        const savedPermissions = data.permissions;

        /*
         * Validate returned property types.
         */
        if (
            !['', 'yes', 'no'].includes(saved.answer) ||
            typeof saved.answer_token !== 'string' ||
            typeof saved.approval_required !== 'boolean' ||
            typeof saved.completed !== 'boolean' ||
            typeof saved.approved !== 'boolean' ||
            typeof saved.adhesive_type !== 'string' ||
            typeof savedPermissions.can_answer !== 'boolean' ||
            typeof savedPermissions.can_undo !== 'boolean' ||
            typeof savedPermissions.can_approve !== 'boolean'
        ) {

            return false;
        }

        /*
         * Every successful operation must
         * return a valid UUID version 4 token.
         */
        const uuidPattern =
            /^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i;

        if (!uuidPattern.test(saved.answer_token)) {

            return false;
        }

        /*
         * Validate the returned adhesive answers.
         */
        if (saved.answer === '') {

            if (
                saved.adhesive_type !== '' ||
                saved.adhesive_matches !== null ||
                saved.adhesive_side_identified !== null ||
                saved.approval_required ||
                saved.approved ||
                saved.completed
            ) {

                return false;
            }

        } else {

            if (
                !validSelection(
                    saved.adhesive_type,
                    saved.adhesive_matches,
                    saved.adhesive_side_identified
                )
            ) {

                return false;
            }

            const expectedAnswer = (
                saved.adhesive_matches === 'no' ||
                saved.adhesive_side_identified === 'no'
            ) ? 'no' : 'yes';

            if (saved.answer !== expectedAnswer) {

                return false;
            }

            if (saved.answer === 'yes') {

                if (
                    saved.approval_required ||
                    saved.approved ||
                    !saved.completed
                ) {

                    return false;
                }

            } else {

                if (
                    !saved.approval_required ||
                    saved.approved !== saved.completed
                ) {

                    return false;
                }
            }
        }

        /*
         * Validate the expected operation outcome.
         */
        if (operation === 'submit_answers') {

            if (
                saved.answer_token === state.answer_token ||
                saved.adhesive_type !== submitted.adhesive_type ||
                saved.adhesive_matches !== submitted.adhesive_matches ||
                saved.adhesive_side_identified !== submitted.adhesive_side_identified ||
                saved.approved
            ) {

                return false;
            }

            const expectedAnswer = (
                submitted.adhesive_matches === 'no' ||
                submitted.adhesive_side_identified === 'no'
            ) ? 'no' : 'yes';

            if (
                saved.answer !== expectedAnswer ||
                saved.completed !== (expectedAnswer === 'yes')
            ) {

                return false;
            }

        } else if (operation === 'approve_no') {

            if (
                saved.answer !== 'no' ||
                !saved.approved ||
                !saved.completed ||
                saved.answer_token !== state.answer_token ||
                saved.adhesive_type !== state.adhesive_type ||
                saved.adhesive_matches !== state.adhesive_matches ||
                saved.adhesive_side_identified !== state.adhesive_side_identified
            ) {

                return false;
            }

        } else {

            return false;
        }

        /*
        * Completed questions cannot be answered
        * or approved again.
        *
        * Completed positive responses may still
        * permit Undo until authorisation occurs.
        */
        if (
            saved.completed &&
            (
                savedPermissions.can_answer ||
                savedPermissions.can_approve
            )
        ) {

            return false;
        }

        /*
        * Undo must never be available for an
        * unanswered or approved response.
        */
        if (
            savedPermissions.can_undo &&
            (
                !['yes', 'no'].includes(saved.answer) ||
                saved.approved
            )
        ) {

            return false;
        }

        return true;
    }

    /*
     * Send a Question 5 AJAX request.
     */
    function saveQuestion(operation) {

        if (requestPending || refreshRequired) {

            return;
        }

        /*
         * Capture the exact submitted values.
         */
        const submitted = {

            adhesive_type:
                selectedAdhesive,

            adhesive_matches:
                selectedMatches,

            adhesive_side_identified:
                selectedSide

        };

        const payload = {

            action:
                'md_calendar_adhesive_check_save',

            nonce:
                mdCalendarSection3.nonce,

            shipment_id:
                shipmentId,

            assignment_revision:
                assignmentRevision,

            question_no:
                '5',

            operation:
                operation,

            answer_token:
                state.answer_token

        };

        /*
         * Only a new submission requires
         * supplementary answer fields.
         */
        if (operation === 'submit_answers') {

            payload.adhesive_type =
                submitted.adhesive_type;

            payload.adhesive_matches =
                submitted.adhesive_matches || '';

            payload.adhesive_side_identified =
                submitted.adhesive_side_identified || '';
        }

  
        /*
        * Reserve an exclusive adhesive saving request.
        */
        const requestName = 'question-5';

        if (
            !window.mdCalendarSection3Page.beginRequest(
                requestName,
                5,
                true
            )
        ) {

            updateControls();

            return;
        }

        requestPending = true;

        updateControls();


        $.ajax({

            url:
                mdCalendarSection3.ajax_url,

            type:
                'POST',

            dataType:
                'json',

            timeout:
                60000,

            data:
                payload

        }).done(function (response) {

            /*
             * Do not trust an unexpected response.
             */
            if (
                !response ||
                response.success !== true ||
                !validResponse(
                    response.data,
                    operation,
                    submitted
                )
            ) {

                refreshRequired = true;

                showMessage(
                    'Unable to verify the saved response. Please refresh the page.'
                );

                return;
            }

            /*
             * Update confirmed database state.
             */
            state = response.data.state;

            permissions = response.data.permissions;

            restoreSavedSelections();

            updateDataAttributes();

            updateQuestionColour();

            showMessage(
                response.data.message,
                state.completed
            );

            /*
            * Reload the server-authoritative workflow state.
            *
            * Internal approval may automatically complete
            * Question 7 and lock the assessment and
            * shipment assignments.
            */
            refreshRequired = true;

            updateControls();

            window.mdCalendarSection3Page.reloadPage();

        }).fail(function (xhr, textStatus) {

            let message =
                'Unable to save the adhesive response.';

            if (
                xhr.responseJSON &&
                xhr.responseJSON.data &&
                typeof xhr.responseJSON.data.message === 'string'
            ) {

                message =
                    xhr.responseJSON.data.message;
            }

            /*
             * Lock the question if the browser
             * can no longer safely determine
             * the current database state.
             */
            if (
                [403, 404, 409].includes(xhr.status) ||
                xhr.status >= 500 ||
                xhr.status === 0 ||
                textStatus === 'timeout' ||
                textStatus === 'parsererror'
            ) {

                refreshRequired = true;

                if (!/refresh/i.test(message)) {

                    message +=
                        ' Please refresh the page.';
                }

            } else {

                restoreSavedSelections();
            }

            showMessage(message);

        }).always(function () {

            requestPending = false;

            /*
            * Preserve the shared refresh-required
            * restriction following uncertain results.
            */
            if (refreshRequired) {

                window.mdCalendarSection3Page.requireRefresh();
            }

            window.mdCalendarSection3Page.endRequest(
                requestName
            );

            updateControls();

        });
    }

    /*
     * Adhesive dropdown change.
     *
     * Clear both temporary supplementary answers.
     * Do not save anything to the database.
     */
    $adhesive.on('change', function () {

        if (
            requestPending ||
            refreshRequired ||
            state.completed ||
            state.answer !== '' ||
            !permissions.can_answer
        ) {

            updateControls();

            return;
        }

        const value = $(this).val();

        selectedAdhesive = [
            '',
            'a0',
            'a1',
            'a2'
        ].includes(value) ? value : '';

        selectedMatches = null;

        selectedSide = null;

        approvalChecked = false;

        showMessage('');

        updateControls();
    });

    /*
     * Supplementary Question A.
     */
    $matchesRadios.on('change', function () {

        if (
            requestPending ||
            refreshRequired ||
            state.completed ||
            state.answer !== '' ||
            !permissions.can_answer ||
            !['a1', 'a2'].includes(selectedAdhesive)
        ) {

            updateControls();

            return;
        }

        selectedMatches = [
            'yes',
            'no'
        ].includes(this.value) ? this.value : null;

        showMessage('');

        updateControls();
    });

    /*
     * Supplementary Question B.
     */
    $sideRadios.on('change', function () {

        if (
            requestPending ||
            refreshRequired ||
            state.completed ||
            state.answer !== '' ||
            !permissions.can_answer ||
            selectedAdhesive !== 'a1'
        ) {

            updateControls();

            return;
        }

        selectedSide = [
            'yes',
            'no'
        ].includes(this.value) ? this.value : null;

        showMessage('');

        updateControls();
    });

    /*
     * Line Manager approval checkbox.
     */
    $approvalCheckbox.on('change', function () {

        if (
            requestPending ||
            refreshRequired ||
            state.completed ||
            state.answer !== 'no' ||
            state.approved ||
            !permissions.can_approve
        ) {

            updateControls();

            return;
        }

        approvalChecked =
            $(this).is(':checked');

        updateControls();
    });

    /*
     * Submit button.
     */
    $submit.on('click', function (event) {

        event.preventDefault();

        if (
            requestPending ||
            refreshRequired ||
            state.completed
        ) {

            return;
        }

        /*
         * Submit a complete adhesive response.
         */
        if (
            state.answer === '' &&
            permissions.can_answer &&
            validSelection(
                selectedAdhesive,
                selectedMatches,
                selectedSide
            )
        ) {

            /*
             * Q5-R15:
             *
             * Display exactly one alert if any
             * applicable supplementary answer
             * is No.
             *
             * Applies to both A1 and A2.
             */
            if (hasNegativeAnswer()) {

                window.alert(
                    'Superadmin authorisation is required before ' +
                    'this question can be completed.\n\n' +

                    'The negative response may be resolved through ' +
                    'internal approval or customer concession ' +
                    'authorisation in Question 7.'
                );
            }

            saveQuestion('submit_answers');

            return;
        }

        /*
        * Internally approve a saved negative
        * adhesive response.
        */
        if (
            state.answer === 'no' &&
            !state.approved &&
            permissions.can_approve &&
            approvalChecked
        ) {

            const confirmed = window.confirm(

                'Are you sure you want to internally approve ' +
                'Question 5?\n\n' +

                'This approval is irreversible.\n\n' +

                'Questions 1-6 will be locked against further ' +
                'Operator amendments and Undo operations.\n\n' +

                'The Operator and Machine assignments will ' +
                'also become locked.\n\n' +

                'Question 7 may automatically complete if ' +
                'all remaining approval requirements have ' +
                'been satisfied.'
            );

            if (!confirmed) {
                return;
            }

            saveQuestion('approve_no');
        }
    });

    /*
     * Initialise from the PHP-rendered
     * confirmed database state.
     */
    updateQuestionColour();

    updateControls();

});





/*
 * Calendar V2
 * Section 3 - Question 7
 * Manufacturing Pre Production Check.
 *
 * Step 3.6F.2
 */
jQuery(function ($) {

    "use strict";

    const $question = $("#md-calendar-question-7");

    if (!$question.length) {
        return;
    }

    const prefix = "#md-calendar-question-7";

    const cssPrefix =
        "md-calendar-shipments-admin-page__";

    const config = window.mdCalendarSection3;

    /*
     * Question controls.
     */
    const $yes = $(prefix + "-yes");
    const $no = $(prefix + "-no");
    const $radios = $yes.add($no);

    const $number = $(prefix + "-number");
    const $status = $(prefix + "-status");
    const $statusIcon = $status.find("i");

    const $submit = $(prefix + "-submit");
    const $undo = $(prefix + "-undo");

    const $concessionFields = $(
        prefix + "-concession-fields"
    );

    const $reason = $(prefix + "-reason");

    const $concessionNumber = $(
        prefix + "-concession-number"
    );

    const $authoriserEmail = $(
        prefix + "-authoriser-email"
    );

    const $add = $(prefix + "-add");

    const $concessions = $(
        prefix + "-concessions"
    );

    const $message = $(prefix + "-message");

    const $notificationWarning = $(
        prefix + "-notification-warning"
    );

    /*
     * Shipment context.
     *
     * Preserve assignment revisions as strings.
     */
    const shipmentId = String(
        $question.attr("data-shipment-id") || ""
    );

    const revision = String(
        $question.attr("data-assignment-revision") || ""
    );

    /*
     * Temporary browser state.
     */
    let state = null;
    let permissions = null;
    let dependencies = null;

    let selectedAnswer = "";

    let notificationStatus = "not_required";
    let notificationWarning = "";

    let requestPending = false;
    let refreshRequired = false;

    let refreshRequest = null;
    let refreshSequence = 0;
    let refreshQueued = false;

    /*
     * Lock all interactive controls.
     */
    function lockControls() {

        $question.find(
            "input, textarea, button"
        ).prop("disabled", true);
    }


    /*
    * Display a question message safely.
    *
    * Successful completion messages use
    * green styling. Advisory and error
    * messages use red styling.
    */
    function showMessage(message, completed = false) {

        const messageClassPrefix =
            "md-calendar-shipments-admin-page__";

        $message.find("p")

            .removeClass(
                messageClassPrefix + "message-alert " +
                messageClassPrefix + "message-submitted"
            )

            .addClass(
                completed
                    ? messageClassPrefix + "message-submitted"
                    : messageClassPrefix + "message-alert"
            )

            .text(message || "");

        $message.toggle(Boolean(message));
    }


    /*
     * Display persistent notification warnings.
     */
    function showNotificationWarning(message) {

        $notificationWarning.find("p").text(
            message || ""
        );

        $notificationWarning.toggle(
            Boolean(message)
        );
    }

    /*
     * Fail closed when the latest saved state
     * cannot safely be established.
     */
    function failClosed(message) {

        refreshRequired = true;

        lockControls();

        showMessage(
            message ||
            "Unable to confirm Question 7. Please refresh the page."
        );
    }

    /*
     * Initial safety lock.
     */
    lockControls();

    /*
     * Verify required configuration.
     */
    if (
        !config ||
        !config.ajax_url ||
        !config.nonce
    ) {

        failClosed(
            "Question configuration is unavailable. Please refresh the page."
        );

        return;
    }

    /*
     * Verify that all required controls exist.
     */
    const requiredControls = [

        $yes,
        $no,
        $number,
        $status,
        $statusIcon,
        $submit,
        $undo,
        $concessionFields,
        $reason,
        $concessionNumber,
        $authoriserEmail,
        $add,
        $concessions,
        $message,
        $notificationWarning
    ];

    if (
        !requiredControls.every(function ($control) {

            return $control.length === 1;

        })
    ) {

        failClosed(
            "Question 7 controls are unavailable. Please refresh the page."
        );

        console.error(
            "Calendar V2: Missing Question 7 controls."
        );

        return;
    }

    /*
     * Preserve any server-generated error.
     */
    if ($question.attr("data-error") === "1") {

        refreshRequired = true;

        return;
    }

    /*
     * Validate shipment context.
     */
    if (
        !/^[1-9][0-9]*$/.test(shipmentId) ||
        !/^(0|[1-9][0-9]{0,19})$/.test(revision)
    ) {

        failClosed(
            "Invalid shipment context. Please refresh the page."
        );

        return;
    }

    /*
     * UUID validation.
     */
    function validUuid(value) {

        return (
            typeof value === "string" &&
            /^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i
                .test(value)
        );
    }

    /*
     * Validate the returned question state,
     * active concessions and permissions.
     */
    function validResponse(data, operation) {

        if (
            !data ||
            String(data.shipment_id) !== shipmentId ||
            String(data.assignment_revision) !== revision ||
            data.question_no !== 7 ||
            !data.state ||
            !data.permissions
        ) {
            return false;
        }

        if (
            operation &&
            data.operation !== operation
        ) {
            return false;
        }

        const savedState = data.state;

        const savedPermissions = data.permissions;

        if (
            !["", "yes", "no"].includes(
                savedState.answer
            ) ||
            typeof savedState.answer_token !== "string" ||
            typeof savedState.completed !== "boolean" ||
            typeof savedState.approved !== "boolean" ||
            typeof savedState.approval_required !== "boolean" ||
            !Array.isArray(savedState.active_concessions) ||
            !Number.isInteger(
                savedState.active_concession_count
            ) ||
            savedState.active_concession_count < 0 ||
            savedState.active_concession_count !==
                savedState.active_concessions.length
        ) {
            return false;
        }

        /*
         * Validate the answer token.
         */
        if (
            savedState.answer_token !== "" &&
            !validUuid(savedState.answer_token)
        ) {
            return false;
        }

        if (
            savedState.answer !== "" &&
            !validUuid(savedState.answer_token)
        ) {
            return false;
        }

        /*
        * Validate state consistency and
        * the manufacturing completion method.
        */
        const automaticInternal = (
            savedState.approval_method === "internal" &&
            savedState.completion_method === "automatic_internal"
        );

        if (automaticInternal) {

            if (
                !["", "no"].includes(savedState.answer) ||
                !savedState.completed ||
                !savedState.approved ||
                !savedState.approval_required ||
                !validUuid(savedState.answer_token) ||
                savedState.active_concession_count !== 0
            ) {
                return false;
            }

        } else if (savedState.answer === "") {

            if (
                savedState.completed ||
                savedState.approved ||
                savedState.approval_required ||
                savedState.active_concession_count !== 0
            ) {
                return false;
            }

        } else if (savedState.answer === "yes") {

            if (
                !savedState.completed ||
                savedState.approved ||
                savedState.approval_required ||
                savedState.active_concession_count !== 0 ||
                savedState.completion_method !== "operator_positive"
            ) {
                return false;
            }

        } else if (savedState.answer === "no") {

            if (
                !savedState.approval_required ||
                savedState.completed !== savedState.approved ||
                (
                    savedState.completed &&
                    (
                        savedState.active_concession_count < 1 ||
                        savedState.approval_method !== "customer_concession" ||
                        savedState.completion_method !== "customer_concession"
                    )
                )
            ) {
                return false;
            }
        }


        /*
         * Validate active concessions.
         */
        const concessionIds = new Set();

        for (
            const concession of
            savedState.active_concessions
        ) {

            if (
                !concession ||
                !validUuid(concession.concession_id) ||
                typeof concession.reason !== "string" ||
                concession.reason.trim() === "" ||
                typeof concession.concession_number !== "string" ||
                concession.concession_number.trim() === "" ||
                typeof concession.authoriser_email !== "string" ||
                concession.authoriser_email.trim() === "" ||
                concession.deleted_by !== null ||
                concession.deleted_at !== null
            ) {
                return false;
            }

            const concessionId =
                concession.concession_id.toLowerCase();

            if (concessionIds.has(concessionId)) {
                return false;
            }

            concessionIds.add(concessionId);
        }

        /*
         * Validate permission flags.
         */
        const permissionKeys = [

            "can_answer_yes",
            "can_answer_no",
            "can_add_concession",
            "can_delete_concession",
            "can_complete_no",
            "can_undo"
        ];

        if (
            !permissionKeys.every(function (key) {

                return (
                    typeof savedPermissions[key] ===
                    "boolean"
                );

            })
        ) {
            return false;
        }


        /*
        * Completed questions cannot be answered
        * or authorised again.
        *
        * Positive responses may still permit Undo.
        */
        if (
            savedState.completed &&
            permissionKeys.some(function (key) {

                return (
                    key !== "can_undo" &&
                    savedPermissions[key]
                );

            })
        ) {
            return false;
        }

        if (
            savedPermissions.can_undo &&
            (
                !["yes", "no"].includes(savedState.answer) ||
                savedState.approved
            )
        ) {
            return false;
        }


        /*
         * Saved answers cannot be changed
         * through the normal answer controls.
         */
        if (
            savedState.answer !== "" &&
            (
                savedPermissions.can_answer_yes ||
                savedPermissions.can_answer_no
            )
        ) {
            return false;
        }

        /*
         * Concession management is available
         * only for a pending negative response.
         */
        if (
            (
                savedPermissions.can_add_concession ||
                savedPermissions.can_delete_concession ||
                savedPermissions.can_complete_no
            ) &&
            (
                savedState.answer !== "no" ||
                savedState.completed
            )
        ) {
            return false;
        }

        if (
            (
                savedPermissions.can_delete_concession ||
                savedPermissions.can_complete_no
            ) &&
            savedState.active_concession_count < 1
        ) {
            return false;
        }

        /*
         * Validate notification information.
         */
        if (
            ![
                "not_required",
                "pending",
                "sent",
                "failed"
            ].includes(data.notification_status) ||
            typeof data.notification_warning !== "string"
        ) {
            return false;
        }


        /*
        * Validate current assessment dependencies
        * returned by the read-only refresh.
        */
        if (!operation) {

            const savedDependencies = data.dependencies;

            if (
                !savedDependencies ||
                typeof savedDependencies.all_answered !== "boolean" ||
                typeof savedDependencies.all_complete !== "boolean" ||
                typeof savedDependencies.stock_complete !== "boolean" ||
                typeof savedDependencies.yes_allowed !== "boolean" ||
                typeof savedDependencies.no_allowed !== "boolean" ||
                !Array.isArray(savedDependencies.unanswered_questions) ||
                !Array.isArray(savedDependencies.incomplete_questions) ||
                !Array.isArray(savedDependencies.negative_questions)
            ) {
                return false;
            }

            function validQuestionNumbers(numbers, minimum) {

                return (
                    new Set(numbers).size === numbers.length &&
                    numbers.every(function (number) {

                        return (
                            Number.isInteger(number) &&
                            number >= minimum &&
                            number <= 6
                        );

                    })
                );
            }

            if (
                !validQuestionNumbers(
                    savedDependencies.unanswered_questions, 1
                ) ||
                !validQuestionNumbers(
                    savedDependencies.incomplete_questions, 1
                ) ||
                !validQuestionNumbers(
                    savedDependencies.negative_questions, 2
                )
            ) {
                return false;
            }

            if (
                savedDependencies.all_answered !==
                    (savedDependencies.unanswered_questions.length === 0) ||

                savedDependencies.all_complete !==
                    (savedDependencies.incomplete_questions.length === 0) ||

                savedDependencies.stock_complete !==
                    !savedDependencies.incomplete_questions.includes(1) ||

                savedDependencies.no_allowed !==
                    savedDependencies.all_answered ||

                savedDependencies.yes_allowed !==
                    (
                        savedDependencies.all_answered &&
                        savedDependencies.all_complete &&
                        savedDependencies.stock_complete &&
                        savedDependencies.negative_questions.length === 0
                    )
            ) {
                return false;
            }

            if (
                savedDependencies.unanswered_questions.some(
                    function (number) {

                        return !savedDependencies
                            .incomplete_questions.includes(number);

                    }
                )
            ) {
                return false;
            }

            if (
                savedPermissions.can_answer_yes &&
                !savedDependencies.yes_allowed
            ) {
                return false;
            }

            if (
                savedPermissions.can_answer_no &&
                !savedDependencies.no_allowed
            ) {
                return false;
            }

            if (
                savedPermissions.can_complete_no &&
                (
                    !savedDependencies.all_answered ||
                    !savedDependencies.stock_complete
                )
            ) {
                return false;
            }

            if (
                savedState.completed &&
                !savedDependencies.all_complete
            ) {
                return false;
            }

            return true;
        }


        /*
         * Every successful saving operation
         * must return a fresh answer token.
         */
        if (
            !validUuid(savedState.answer_token) ||
            !state ||
            savedState.answer_token.toLowerCase() ===
                state.answer_token.toLowerCase()
        ) {
            return false;
        }

        /*
         * Validate the expected operation result.
         */
        switch (operation) {

            case "submit_yes":

                return (
                    savedState.answer === "yes" &&
                    savedState.completed &&
                    !savedState.approved
                );

            case "record_no":

                return (
                    savedState.answer === "no" &&
                    !savedState.completed &&
                    !savedState.approved &&
                    savedState.active_concession_count === 0
                );

            case "add_concession":

                return (
                    savedState.answer === "no" &&
                    !savedState.completed &&
                    savedState.active_concession_count ===
                        state.active_concession_count + 1
                );

            case "delete_concession":

                return (
                    savedState.answer === "no" &&

                    savedState.active_concession_count ===
                        state.active_concession_count - 1 &&

                    (
                        (
                            !savedState.completed &&
                            !savedState.approved
                        ) ||
                        (
                            automaticInternal &&
                            savedState.completed &&
                            savedState.approved &&
                            savedState.active_concession_count === 0
                        )
                    )
                );

            case "complete_no":

                return (
                    savedState.answer === "no" &&
                    savedState.completed &&
                    savedState.approved &&
                    savedState.active_concession_count >= 1 &&
                    savedState.active_concession_count ===
                        state.active_concession_count
                );

            default:

                return false;
        }
    }

    /*
     * Update red/green question styling.
     */
    function updateQuestionColour() {

        const colour = state.completed
            ? "green"
            : "red";

        $question.removeClass(
            cssPrefix + "checks-red " +
            cssPrefix + "checks-green"
        );

        $question.addClass(
            cssPrefix + "checks-" + colour
        );

        $number.removeClass(
            cssPrefix + "checks-number-red " +
            cssPrefix + "checks-number-green"
        );

        $number.addClass(
            cssPrefix + "checks-number-" + colour
        );

        $status.removeClass(
            cssPrefix + "checks-status-red " +
            cssPrefix + "checks-status-green"
        );

        $status.addClass(
            cssPrefix + "checks-status-" + colour
        );

        $status.attr(
            "aria-label",
            state.completed
                ? "Completed"
                : "Incomplete"
        );

        $statusIcon.removeClass(
            "fa-circle-check fa-circle-xmark"
        );

        $statusIcon.addClass(
            state.completed
                ? "fa-circle-check"
                : "fa-circle-xmark"
        );
    }

    /*
     * Synchronise HTML data attributes.
     */
    function updateDataAttributes() {

        $question.attr({

            "data-answer":
                state.answer,

            "data-answer-token":
                state.answer_token,

            "data-completed":
                state.completed ? "1" : "0",

            "data-approved":
                state.approved ? "1" : "0",

            "data-approval-method":
                state.approval_method,

            "data-completion-method":
                state.completion_method,

            "data-active-concession-count":
                String(
                    state.active_concession_count
                ),

            "data-can-answer-yes":
                permissions.can_answer_yes ? "1" : "0",

            "data-can-answer-no":
                permissions.can_answer_no ? "1" : "0",

            "data-can-add-concession":
                permissions.can_add_concession ? "1" : "0",

            "data-can-delete-concession":
                permissions.can_delete_concession ? "1" : "0",

            "data-can-complete-no":
                permissions.can_complete_no ? "1" : "0",

            "data-can-undo":
                permissions.can_undo ? "1" : "0",

            "data-dependencies-complete":
                dependencies.all_complete ? "1" : "0",

            "data-dependencies-answered":
                dependencies.all_answered ? "1" : "0",

            "data-stock-complete":
                dependencies.stock_complete ? "1" : "0",

            "data-negative-questions":
                JSON.stringify(
                    dependencies.negative_questions
                ),

            "data-notification-status":
                notificationStatus
        });
    }

    /*
     * Clear concession input fields.
     *
     * Called only following a confirmed
     * successful Add operation.
     */
    function clearConcessionFields() {

        $reason.val("");

        $concessionNumber.val("");

        $authoriserEmail.val("");
    }

    /*
     * Render saved concessions.
     *
     * All customer-provided content is
     * inserted as text, never raw HTML.
     */
    function renderConcessions() {

        $concessions.empty();

        if (
            state.answer !== "no" ||
            state.active_concession_count === 0
        ) {

            $concessions.hide();

            return;
        }

        state.active_concessions.forEach(
            function (concession) {

                const $panel = $("<p>").addClass(
                    cssPrefix + "message-submitted mt-1"
                );

                $panel.attr(
                    "data-concession-id",
                    concession.concession_id
                );

                /*
                 * Reason for concession.
                 */
                $("<strong>")
                    .text("Reason for concession: ")
                    .appendTo($panel);

                $("<span>")
                    .css("white-space", "pre-wrap")
                    .text(concession.reason)
                    .appendTo($panel);

                $panel.append($("<br>"));

                /*
                 * Customer concession number.
                 */
                $("<strong>")
                    .text("Concession No: ")
                    .appendTo($panel);

                $("<span>")
                    .text(
                        concession.concession_number
                    )
                    .appendTo($panel);

                $panel.append($("<br>"));

                /*
                 * Customer authoriser email.
                 */
                $("<strong>")
                    .text("Email: ")
                    .appendTo($panel);

                $("<span>")
                    .text(
                        concession.authoriser_email
                    )
                    .appendTo($panel);

                /*
                 * Delete control.
                 *
                 * Never display deletion controls
                 * for completed questions.
                 */
                if (
                    permissions.can_delete_concession &&
                    !state.completed
                ) {

                    const $delete = $("<button>", {

                        type: "button",

                        "class":
                            "md-calendar-question-7-delete",

                        "aria-label":
                            "Delete concession",

                        title:
                            "Delete concession",

                        "data-concession-id":
                            concession.concession_id
                    });

                    $delete.css({

                        background: "none",
                        border: "0",
                        padding: "0"
                    });

                    $("<i>").addClass(

                        "fa-solid fa-trash " +

                        cssPrefix +
                        "message-submitted-icon"

                    ).appendTo($delete);

                    $panel.append($delete);
                }

                $concessions.append($panel);
            }
        );

        $concessions.show();
    }


    /*
    * Display the appropriate manufacturing advisory.
    */

    function updateAdvisory() {

        /*
        * Display the confirmed completion
        * method using green success styling.
        */
        if (state.completed) {

            if (
                state.completion_method ===
                    "automatic_internal"
            ) {

                showMessage(
                    "Manufacturing check automatically completed following internal Superadmin approval.",
                    true
                );

            } else if (
                state.completion_method ===
                    "customer_concession"
            ) {

                showMessage(
                    "Manufacturing check successfully completed through customer concession authorisation.",
                    true
                );

            } else {

                showMessage(
                    "Manufacturing check successfully completed.",
                    true
                );
            }

            return;
        }

        if (!dependencies.all_answered) {

            showMessage(
                "Questions 1-6 must be answered before this question can be answered."
            );

            return;
        }

        if (state.answer === "no") {

            if (permissions.can_add_concession) {

                if (!dependencies.stock_complete) {

                    showMessage(
                        "Question 1 stock shortage approval must be completed independently before customer concession authorisation can be submitted."
                    );

                } else if (
                    state.active_concession_count === 0
                ) {

                    showMessage(
                        "At least one active concession is required before this question can be completed."
                    );

                } else {

                    showMessage("");
                }

            } else {

                showMessage(
                    "Awaiting Superadmin concession authorisation or internal approval."
                );
            }

            return;
        }

        if (
            dependencies.negative_questions.length > 0
        ) {

            showMessage(

                "Yes is unavailable because a negative response was recorded in Question(s): " +

                dependencies.negative_questions.join(", ") +

                "."
            );

            return;
        }

        if (!dependencies.stock_complete) {

            showMessage(
                "Question 1 stock shortage approval remains outstanding."
            );

            return;
        }

        showMessage("");
    }


    

    /*
     * Validate the concession input fields
     * before sending an Add request.
     *
     * PHP remains the authoritative validator.
     */
    function validConcessionFields() {

        const reason = String(
            $reason.val() || ""
        ).trim();

        const number = String(
            $concessionNumber.val() || ""
        ).trim();

        const email = String(
            $authoriserEmail.val() || ""
        ).trim();

        return (
            reason.length > 0 &&
            Array.from(reason).length <= 2000 &&
            number.length > 0 &&
            Array.from(number).length <= 100 &&
            email.length > 0 &&
            email.length <= 254 &&
            /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)
        );
    }

    /*
     * Update all interactive controls.
     */
    function updateControls() {

        lockControls();

        if (
            !state ||
            !permissions ||
            !dependencies ||
            refreshRequired
        ) {
            return;
        }

        const locked = (

            requestPending ||

            refreshRequest !== null ||

            state.completed
        );

        /*
         * Restore saved or temporary selection.
         */
        $radios.prop("checked", false);

        if (selectedAnswer === "yes") {

            $yes.prop("checked", true);

        } else if (selectedAnswer === "no") {

            $no.prop("checked", true);
        }

        /*
        * Operator answer controls.
        */
        $yes.prop(

            "disabled",

            locked ||

            state.answer !== "" ||

            !dependencies.yes_allowed ||

            !permissions.can_answer_yes
        );

        $no.prop(

            "disabled",

            locked ||

            state.answer !== "" ||

            !dependencies.all_answered ||

            !permissions.can_answer_no
        );

        /*
         * Superadmin concession input controls.
         */
        const showConcessionFields = (

            state.answer === "no" &&

            !state.completed &&

            permissions.can_add_concession
        );

        $concessionFields.toggle(
            showConcessionFields
        );

        $reason
            .add($concessionNumber)
            .add($authoriserEmail)
            .prop(

                "disabled",

                locked || !showConcessionFields
            );

        $add.prop(

            "disabled",

            locked ||

            !showConcessionFields ||

            !validConcessionFields()
        );

        /*
         * Individual concession deletion.
         */
        $concessions.find(
            ".md-calendar-question-7-delete"
        ).prop(

            "disabled",

            locked ||

            !permissions.can_delete_concession
        );


        /*
        * Positive response submission.
        */
        const canSubmitYes = (

            state.answer === "" &&

            selectedAnswer === "yes" &&

            dependencies.yes_allowed &&

            permissions.can_answer_yes
        );

        /*
        * Customer concession authorisation.
        *
        * Earlier manufacturing questions may still
        * have outstanding negative responses.
        */
        const canCompleteNo = (

            state.answer === "no" &&

            dependencies.all_answered &&

            dependencies.stock_complete &&

            permissions.can_complete_no &&

            state.active_concession_count >= 1
        );


        $submit.prop(

            "disabled",

            locked ||

            !(canSubmitYes || canCompleteNo)
        );

        /*
        * Shared Undo control.
        *
        * Completed positive responses may still
        * be undone before irreversible authorisation.
        */
        const showUndo = (

            permissions.can_undo &&

            ["yes", "no"].includes(state.answer) &&

            !state.approved
        );

        $undo
            .toggle(showUndo)
            .prop(

                "disabled",

                requestPending ||

                refreshRequired ||

                refreshRequest !== null ||

                !showUndo
            );

        updateQuestionColour();

        updateDataAttributes();

        showNotificationWarning(
            notificationWarning
        );
    }

    /*
     * Apply a validated server response.
     */
    function applyResponse(data) {

        const previousToken = state
            ? state.answer_token
            : null;

        const previousSelection =
            selectedAnswer;

        state = data.state;

        permissions = data.permissions;

        if (data.dependencies) {

            dependencies = data.dependencies;
        }

        notificationStatus =
            data.notification_status;

        notificationWarning =
            data.notification_warning;

        /*
         * Preserve an unsaved Yes selection
         * only when the answer token has not
         * changed and Yes remains permitted.
         */
        if (

            state.answer === "" &&

            previousToken === state.answer_token &&

            previousSelection === "yes" &&

            permissions.can_answer_yes

        ) {

            selectedAnswer = "yes";

        } else {

            selectedAnswer = state.answer;
        }

        renderConcessions();

        updateAdvisory();

        updateControls();
    }

    /*
     * Extract a safe AJAX error message.
     */
    function getErrorMessage(xhr, fallback) {

        if (
            xhr.responseJSON &&
            xhr.responseJSON.data &&
            typeof xhr.responseJSON.data.message ===
                "string"
        ) {

            return xhr.responseJSON.data.message;
        }

        return fallback;
    }

    /*
     * Retrieve current server-authoritative
     * dependencies, state and permissions.
     */
    function refreshManufacturingCheck() {

        if (refreshRequired) {
            return;
        }

        /*
         * Do not overlap a read-only refresh
         * with a Question 7 saving operation.
         */
        if (requestPending) {

            refreshQueued = true;

            return;
        }

        lockControls();

        /*
        * Prevent Section 3 Final Save while the
        * manufacturing state is being refreshed.
        */
        $question.attr(
            "data-refresh-pending",
            "1"
        );

        const sequence = ++refreshSequence;

        /*
         * Cancel an older refresh.
         */
        if (refreshRequest) {

            refreshRequest.abort();
        }

        refreshRequest = $.ajax({

            url: config.ajax_url,

            type: "POST",

            dataType: "json",

            timeout: 30000,

            data: {

                action:
                    "md_calendar_manufacturing_check_refresh",

                nonce:
                    config.nonce,

                shipment_id:
                    shipmentId,

                assignment_revision:
                    revision,

                question_no:
                    "7"
            }

        }).done(function (response) {

            if (sequence !== refreshSequence) {
                return;
            }

            if (
                !response ||
                response.success !== true ||
                !validResponse(response.data, null)
            ) {

                failClosed(
                    "Unable to validate Question 7. Please refresh the page."
                );

                return;
            }

            /*
             * Do not silently adopt a changed
             * answer token from another session.
             */
            const previousToken = state
                ? state.answer_token
                : String(
                    $question.attr(
                        "data-answer-token"
                    ) || ""
                );

            const previousAnswer = state
                ? state.answer
                : String(
                    $question.attr(
                        "data-answer"
                    ) || ""
                );

            if (
                response.data.state.answer_token !==
                    previousToken ||
                response.data.state.answer !==
                    previousAnswer
            ) {

                failClosed(
                    "Question 7 has changed. Please refresh the page."
                );

                return;
            }

            applyResponse(response.data);

        }).fail(function (xhr, textStatus) {

            if (
                sequence !== refreshSequence ||
                textStatus === "abort"
            ) {
                return;
            }

            failClosed(

                getErrorMessage(

                    xhr,

                    "Unable to refresh Question 7. Please refresh the page."
                )
            );
   
            }).always(function () {

                if (sequence === refreshSequence) {

                    refreshRequest = null;

                    updateControls();

                    /*
                    * The latest manufacturing refresh
                    * has now finished.
                    */
                    $question.attr(
                        "data-refresh-pending",
                        "0"
                    );

                    window.mdCalendarSection3Page
                        .restoreAfterManufacturingRefresh();
                }

            });
    
    }

    /*
     * Shared Question 7 saving request.
     */
    function saveQuestion(operation, extraData) {

        if (
            !state ||
            !permissions ||
            !dependencies ||
            requestPending ||
            refreshRequired ||
            refreshRequest !== null ||
            state.completed
        ) {
            return;
        }

        /*
         * Verify the current browser permissions.
         *
         * PHP will independently verify these
         * again inside the database transaction.
         */
        const operationPermissions = {

            submit_yes:
                "can_answer_yes",

            record_no:
                "can_answer_no",

            add_concession:
                "can_add_concession",

            delete_concession:
                "can_delete_concession",

            complete_no:
                "can_complete_no"
        };

        const permissionKey =
            operationPermissions[operation];

        if (
            !permissionKey ||

            !permissions[permissionKey] ||

            !dependencies.all_answered ||

            (
                operation === "submit_yes" &&
                !dependencies.yes_allowed
            ) ||

            (
                operation === "complete_no" &&
                !dependencies.stock_complete
            )
        ) {

            updateControls();

            return;
        }


        /*
        * Reserve an exclusive manufacturing
        * saving request.
        *
        * Adding a concession does not reload
        * the shipment details page.
        */
        const requestName = "question-7";


        const willReload = (
            operation !== "add_concession"
        );

        /*
        * Deleting an existing concession does not
        * save temporary new concession inputs.
        *
        * Include Question 7 in the unsaved input
        * check for this operation.
        */
        const excludedQuestion = (
            operation === "delete_concession"
        )
            ? 0
            : 7;

        if (
            !window.mdCalendarSection3Page.beginRequest(
                requestName,
                excludedQuestion,
                willReload
            )
        ) {

            selectedAnswer = state.answer;

            updateControls();

            return;
        }

        requestPending = true;

        updateControls();

        showMessage(
            operation === "record_no"
                ? "Saving manufacturing response..."
                : "Saving question..."
        );



        const requestData = {

            action:
                "md_calendar_manufacturing_check_save",

            nonce:
                config.nonce,

            shipment_id:
                shipmentId,

            assignment_revision:
                revision,

            question_no:
                "7",

            operation:
                operation,

            answer_token:
                state.answer_token
        };

        /*
         * Add operation-specific parameters.
         */
        if (operation === "add_concession") {

            requestData.reason =
                extraData.reason;

            requestData.concession_number =
                extraData.concession_number;

            requestData.authoriser_email =
                extraData.authoriser_email;
        }

        if (operation === "delete_concession") {

            requestData.concession_id =
                extraData.concession_id;
        }

        $.ajax({

            url: config.ajax_url,

            type: "POST",

            dataType: "json",

            timeout: 60000,

            data: requestData

        }).done(function (response) {

            /*
             * Verify successful database confirmation.
             */
            if (
                !response ||
                response.success !== true ||
                !validResponse(
                    response.data,
                    operation
                )
            ) {

                failClosed(
                    "The saved manufacturing state could not be confirmed. Please refresh the page."
                );

                return;
            }

            /*
             * Verify that a deleted concession
             * is absent from the active list.
             */
            if (
                operation === "delete_concession" &&
                response.data.state.active_concessions.some(
                    function (concession) {

                        return (
                            concession.concession_id
                                .toLowerCase() ===

                            requestData.concession_id
                                .toLowerCase()
                        );
                    }
                )
            ) {

                failClosed(
                    "The concession deletion could not be confirmed. Please refresh the page."
                );

                return;
            }

            /*
             * Apply confirmed server state.
             */
            applyResponse(response.data);

            /*
             * Clear input fields only after
             * a successful Add operation.
             */
            if (operation === "add_concession") {

                clearConcessionFields();
            }


            /*
            * Reload the server-authoritative assessment
            * after operations that may affect other
            * questions or workflow permissions.
            */
            if (operation !== "add_concession") {

                refreshRequired = true;

                lockControls();

                window.mdCalendarSection3Page.reloadPage();

                return;
            }

            /*
            * Adding an unsubmitted concession does not
            * introduce an irreversible workflow lock.
            */
            updateAdvisory();


        }).fail(function (xhr, textStatus) {

            const message = getErrorMessage(

                xhr,

                "Unable to save the manufacturing response."
            );

            /*
             * Fail closed if the saved state
             * may have changed or the outcome
             * of the request is uncertain.
             */
            if (
                xhr.status === 403 ||
                xhr.status === 404 ||
                xhr.status === 409 ||
                xhr.status >= 500 ||
                xhr.status === 0 ||
                textStatus === "timeout" ||
                textStatus === "parsererror"
            ) {

                failClosed(

                    message +

                    " Please refresh the page before continuing."
                );

                return;
            }

            /*
             * Restore the last confirmed answer.
             *
             * Preserve concession input values
             * so validation errors can be corrected.
             */
            selectedAnswer = state.answer;

            showMessage(message);

        }).always(function () {

            requestPending = false;

            if (refreshRequired) {

                window.mdCalendarSection3Page.requireRefresh();
            }

            window.mdCalendarSection3Page.endRequest(
                requestName
            );

            if (
                refreshQueued &&
                !refreshRequired
            ) {

                refreshQueued = false;

                refreshManufacturingCheck();

                return;
            }

            updateControls();

        });
    }

    /*
     * Yes/No answer selection.
     */
    $radios.on("change", function () {

        if (
            !state ||
            !permissions ||
            requestPending ||
            refreshRequired ||
            refreshRequest !== null ||
            state.completed ||
            state.answer !== ""
        ) {

            updateControls();

            return;
        }

        /*
         * Yes:
         * Enable Submit but do not save yet.
         */
        if (
            this.value === "yes" &&
            permissions.can_answer_yes
        ) {

            selectedAnswer = "yes";

            updateAdvisory();

            updateControls();

            return;
        }

        /*
         * No:
         * Immediately save the negative response.
         *
         * PHP reserves and sends the automatic
         * generic concession notification.
         */
        if (
            this.value === "no" &&
            permissions.can_answer_no
        ) {

            selectedAnswer = "no";

            saveQuestion("record_no");

            return;
        }

        selectedAnswer = state.answer;

        updateControls();
    });

    /*
     * Monitor concession input fields.
     */
    $reason
        .add($concessionNumber)
        .add($authoriserEmail)
        .on("input change", function () {

            updateControls();
        });

    /*
     * Add concession.
     */
    $add.on("click", function (event) {

        event.preventDefault();

        if (
            !state ||
            !permissions ||
            requestPending ||
            refreshRequired ||
            refreshRequest !== null ||
            state.completed ||
            state.answer !== "no" ||
            !permissions.can_add_concession
        ) {
            return;
        }

        if (!validConcessionFields()) {

            showMessage(
                "Please enter a valid reason, concession number and authoriser email."
            );

            return;
        }

        saveQuestion(

            "add_concession",

            {

                reason:
                    String(
                        $reason.val() || ""
                    ).trim(),

                concession_number:
                    String(
                        $concessionNumber.val() || ""
                    ).trim(),

                authoriser_email:
                    String(
                        $authoriserEmail.val() || ""
                    ).trim()
            }
        );
    });

    /*
     * Delete an individual concession.
     *
     * Delegated event handler supports
     * dynamically rendered concession panels.
     */
    $concessions.on(

        "click",

        ".md-calendar-question-7-delete",

        function (event) {

            event.preventDefault();

            if (
                !state ||
                !permissions ||
                requestPending ||
                refreshRequired ||
                refreshRequest !== null ||
                state.completed ||
                state.answer !== "no" ||
                !permissions.can_delete_concession
            ) {
                return;
            }

            const concessionId = String(

                $(this).attr(
                    "data-concession-id"
                ) || ""
            );

            if (!validUuid(concessionId)) {

                failClosed(
                    "Invalid concession identifier. Please refresh the page."
                );

                return;
            }

            const concessionExists =
                state.active_concessions.some(
                    function (concession) {

                        return (
                            concession.concession_id
                                .toLowerCase() ===

                            concessionId.toLowerCase()
                        );
                    }
                );

            if (!concessionExists) {

                failClosed(
                    "The concession could not be identified. Please refresh the page."
                );

                return;
            }

   
            let confirmationMessage =

                "Are you sure you want to delete this concession?\n\n" +

                "The concession will be removed from the active list, but its audit history will be retained.";

            if (state.active_concession_count === 1) {

                confirmationMessage +=

                    "\n\nThis is the last active concession." +

                    "\n\nIf all internal approval requirements have been satisfied, deleting this concession may automatically complete Question 7." +

                    "\n\nAutomatic completion is irreversible.";
            }

            const confirmed = window.confirm(
                confirmationMessage
            );
  

            if (!confirmed) {
                return;
            }

            saveQuestion(

                "delete_concession",

                {

                    concession_id:
                        concessionId
                }
            );
        }
    );

    /*
     * Submit Question 7.
     */
    $submit.on("click", function (event) {

        event.preventDefault();

        if (
            !state ||
            !permissions ||
            requestPending ||
            refreshRequired ||
            refreshRequest !== null ||
            state.completed
        ) {
            return;
        }

        /*
         * Operator submits Yes.
         */
        if (
            state.answer === "" &&
            selectedAnswer === "yes" &&
            permissions.can_answer_yes
        ) {

            saveQuestion("submit_yes");

            return;
        }

        /*
         * Superadmin completes No.
         */
        if (
            state.answer === "no" &&
            permissions.can_complete_no &&
            state.active_concession_count >= 1
        ) {

            /*
             * Prevent unsaved concession input
             * from being silently discarded.
             */
            const unsavedConcession = (

                String(
                    $reason.val() || ""
                ).trim() !== "" ||

                String(
                    $concessionNumber.val() || ""
                ).trim() !== "" ||

                String(
                    $authoriserEmail.val() || ""
                ).trim() !== ""
            );

            if (unsavedConcession) {

                showMessage(
                    "Please add or clear the unsaved concession details before completing Question 7."
                );

                return;
            }

            const confirmed = window.confirm(

                "Are you sure you want to submit customer concession authorisation?\n\n" +

                "This authorisation is irreversible.\n\n" +

                "All applicable outstanding manufacturing questions will be completed.\n\n" +

                "Questions 1-7 will be locked against further amendments and Undo operations.\n\n" +

                "The saved concessions and both the Operator and Machine assignments will also become locked."
            );

            if (!confirmed) {
                return;
            }

            saveQuestion("complete_no");
        }
    });


    /*
     * Initial server-authoritative refresh.
     */
    refreshManufacturingCheck();

});





/*
 * Calendar V2
 * Section 3 - Question 8.
 *
 * Materials Checker confirmation.
 */
jQuery(function ($) {

    "use strict";

    const $question = $("#md-calendar-question-8");

    /*
     * Only initialise on pages containing Question 8.
     */
    if ($question.length !== 1) {

        return;
    }

    /*
     * Question controls.
     */
    const $checker = $question.find(
        "#md-calendar-question-8-checker"
    );

    const $checkerDetails = $question.find(
        "#md-calendar-question-8-checker-details"
    );

    const $checkerEmail = $question.find(
        "#md-calendar-question-8-checker-email"
    );

    const $submit = $question.find(
        "#md-calendar-question-8-submit"
    );

    const $message = $question.find(
        "#md-calendar-question-8-message"
    );

    /*
     * Shared Section 3 page controller.
     */
    const page = window.mdCalendarSection3Page;

    const config = window.mdCalendarSection3;

    const requestName = "materials-check-save";

    /*
     * Retrieve server-rendered state.
     *
     * Assignment revisions and user IDs
     * must remain strings.
     */
    const shipmentId = $question.attr(
        "data-shipment-id"
    );

    const assignmentRevision = $question.attr(
        "data-assignment-revision"
    );

    const answerToken = $question.attr(
        "data-answer-token"
    );

    const answer = $question.attr(
        "data-answer"
    );

    const completed = $question.attr(
        "data-completed"
    ) === "1";

    const canSubmit = $question.attr(
        "data-can-submit"
    ) === "1";

    const currentUserId = $question.attr(
        "data-current-user-id"
    ) || "";

    const currentUserEmail = $question.attr(
        "data-current-user-email"
    ) || "";

    let requestPending = false;

    let refreshRequired = false;

    /*
     * UUID version 4 validation.
     */
    function isValidToken(token) {

        return (
            typeof token === "string" &&

            /^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i.test(
                token
            )
        );
    }

    /*
     * Display a question message.
     */
    function showMessage(message) {

        $message
            .removeClass(
                "md-calendar-shipments-admin-page__message-submitted"
            )
            .addClass(
                "md-calendar-shipments-admin-page__message-alert"
            )
            .text(message)
            .show();
    }

    /*
     * Prevent further submissions when
     * the saved state cannot be confirmed.
     */
    function failClosed(message) {

        refreshRequired = true;

        $checker.prop("disabled", true);

        $submit.prop("disabled", true);

        $question.find(
            ".md-calendar-question-undo"
        ).prop("disabled", true);

        showMessage(message);

        if (
            page &&
            typeof page.requireRefresh === "function"
        ) {

            page.requireRefresh();
        }
    }

    /*
     * Validate the selected Materials Checker.
     *
     * The only permitted selection is the
     * authenticated user's own identity.
     */
    function hasValidSelection() {

        const selectedChecker = String(
            $checker.val() || ""
        );

        return (
            /^[1-9][0-9]*$/.test(currentUserId) &&

            selectedChecker === currentUserId &&

            currentUserEmail !== "" &&

            $checker.find(
                "option:selected"
            ).length === 1 &&

            !$checker.find(
                "option:selected"
            ).is(":disabled")
        );
    }

    /*
     * Update the Materials Checker controls.
     */
    function updateControls() {

        const allowSelection = (
            canSubmit &&
            !completed &&
            !requestPending &&
            !refreshRequired
        );

        $checker.prop(
            "disabled",
            !allowSelection
        );

        $submit.prop(
            "disabled",

            !allowSelection ||
            !hasValidSelection()
        );
    }

    /*
     * Update the automatically populated
     * Materials Checker email address.
     *
     * Never overwrite a saved historical identity.
     */
    function updateCheckerDetails() {

        if (completed) {

            return;
        }

        if (
            canSubmit &&
            hasValidSelection()
        ) {

            $checkerEmail.text(
                currentUserEmail
            );

            $checkerDetails.show();

        } else {

            $checkerEmail.text("");

            $checkerDetails.hide();
        }

        updateControls();
    }

    /*
     * Preserve PHP-rendered error messages.
     */
    if (
        $question.attr("data-error") === "1"
    ) {

        $checker.prop("disabled", true);

        $submit.prop("disabled", true);

        return;
    }

    /*
     * Validate the shared page controller
     * and AJAX configuration.
     */
    if (
        !page ||

        typeof page.beginRequest !== "function" ||

        typeof page.endRequest !== "function" ||

        typeof page.reloadPage !== "function" ||

        typeof page.requireRefresh !== "function" ||

        !config ||

        typeof config.ajax_url !== "string" ||

        config.ajax_url === "" ||

        typeof config.nonce !== "string" ||

        config.nonce === ""
    ) {

        failClosed(
            "The Materials Checker configuration is unavailable. Please refresh the page."
        );

        return;
    }

    /*
     * Validate server-rendered identifiers
     * and question state.
     */
    if (
        $checker.length !== 1 ||

        $submit.length !== 1 ||

        $checkerDetails.length !== 1 ||

        $checkerEmail.length !== 1 ||

        $message.length !== 1 ||

        !/^[1-9][0-9]*$/.test(
            shipmentId || ""
        ) ||

        !/^(0|[1-9][0-9]{0,19})$/.test(
            assignmentRevision || ""
        ) ||

        (
            assignmentRevision.length === 20 &&
            assignmentRevision >
                "18446744073709551615"
        ) ||

        $question.attr("data-question-no") !== "8" ||

        $question.attr("data-error") !== "0" ||

        $question.attr("data-approved") !== "0" ||

        !["0", "1"].includes(
            $question.attr("data-completed")
        ) ||

        !["0", "1"].includes(
            $question.attr("data-can-submit")
        ) ||

        !["0", "1"].includes(
            $question.attr("data-can-undo")
        ) ||

        !["0", "1"].includes(
            $question.attr("data-dependencies-complete")
        ) ||

        (
            answerToken !== "" &&
            !isValidToken(answerToken)
        ) ||

        (
            completed &&
            (
                answer !== "yes" ||
                !isValidToken(answerToken) ||
                canSubmit ||
                $question.attr(
                    "data-dependencies-complete"
                ) !== "1"
            )
        ) ||

        (
            !completed &&
            (
                answer !== "" ||
                $question.attr(
                    "data-can-undo"
                ) !== "0"
            )
        ) ||

        (
            canSubmit &&
            (
                !/^[1-9][0-9]*$/.test(
                    currentUserId
                ) ||

                currentUserEmail === "" ||

                $question.attr(
                    "data-dependencies-complete"
                ) !== "1"
            )
        )
    ) {

        failClosed(
            "The Materials Checker state could not be validated. Please refresh the page."
        );

        return;
    }

    /*
     * Retrieve a server error message.
     */
    function getErrorMessage(response) {

        if (
            response &&
            response.data &&
            typeof response.data.message === "string" &&
            response.data.message.trim() !== ""
        ) {

            return response.data.message;
        }

        return "Unable to save the Materials Checker confirmation.";
    }

    /*
     * Submit the Materials Checker confirmation.
     */
    function saveQuestion() {

        if (
            requestPending ||
            refreshRequired ||
            completed ||
            !canSubmit ||
            !hasValidSelection()
        ) {

            return;
        }

        /*
         * Acquire the shared request lock.
         *
         * Exclude Question 8 from its own
         * unsaved input confirmation.
         */
        if (
            !page.beginRequest(
                requestName,
                8,
                true
            )
        ) {

            return;
        }

        requestPending = true;

        updateControls();

        showMessage(
            "Saving Materials Checker confirmation..."
        );

        /*
         * Only submit the selected user ID.
         *
         * PHP independently retrieves the
         * authenticated user's name and email.
         */
        const requestData = {

            action:
                "md_calendar_materials_check_save",

            nonce:
                config.nonce,

            shipment_id:
                shipmentId,

            assignment_revision:
                assignmentRevision,

            question_no:
                "8",

            answer_token:
                answerToken,

            checker_user_id:
                currentUserId
        };

        $.ajax({

            url: config.ajax_url,

            type: "POST",

            dataType: "json",

            data: requestData,

            timeout: 30000

        }).done(function (response) {

            /*
             * Validate the AJAX success response.
             */
            if (
                !response ||

                response.success !== true ||

                !response.data ||

                typeof response.data !== "object"
            ) {

                failClosed(

                    getErrorMessage(response) +

                    " Please refresh the page before continuing."
                );

                return;
            }

            const data = response.data;

            const state = data.state;

            /*
             * Verify shipment context and
             * the newly persisted confirmation.
             */
            if (
                data.shipment_id !== Number(
                    shipmentId
                ) ||

                data.assignment_revision !==
                    assignmentRevision ||

                data.question_no !== 8 ||

                data.reload_required !== true ||

                !state ||

                typeof state !== "object" ||

                state.answer !== "yes" ||

                state.completed !== true ||

                state.approved !== false ||

                state.approval_required !== false ||

                state.approval_method !== "" ||

                state.completion_method !==
                    "operator_positive" ||

                !isValidToken(
                    state.answer_token
                ) ||

                state.answer_token ===
                    answerToken ||

                state.checker_user_id !==
                    currentUserId ||

                typeof state.checker_name !== "string" ||

                state.checker_name.trim() === "" ||

                typeof state.checker_email !== "string" ||

                state.checker_email.trim() === ""
            ) {

                failClosed(
                    "The saved Materials Checker confirmation could not be verified. Please refresh the page."
                );

                return;
            }

            /*
             * Reload the server-authoritative state.
             *
             * The shared page controller preserves
             * the current scroll position.
             */
            refreshRequired = true;

            updateControls();

            page.reloadPage();

        }).fail(function (xhr) {

            /*
             * Do not allow another submission
             * until the database state is confirmed.
             */
            failClosed(

                getErrorMessage(
                    xhr.responseJSON
                ) +

                " Please refresh the page before continuing."
            );

        }).always(function () {

            requestPending = false;

            if (refreshRequired) {

                page.requireRefresh();
            }

            page.endRequest(
                requestName
            );

            updateControls();
        });
    }

    /*
     * Materials Checker selection.
     */
    $checker.on(
        "change.mdCalendarMaterialsCheck",

        function () {

            if (
                requestPending ||
                refreshRequired ||
                completed ||
                !canSubmit
            ) {

                return;
            }

            updateCheckerDetails();
        }
    );

    /*
     * Submit button.
     */
    $submit.on(
        "click.mdCalendarMaterialsCheck",

        function (event) {

            event.preventDefault();

            saveQuestion();
        }
    );

    /*
     * Initialise the server-rendered controls.
     *
     * Completed confirmations retain their
     * historical name and email address.
     */
    if (completed) {

        updateControls();

    } else {

        updateCheckerDetails();
    }

});




/*
 * Calendar V2
 * Task 3.8C - Section 3 Final Save.
 *
 * Dynamic Save button state.
 * Shared request coordination.
 * Server-authoritative completion.
 */
jQuery(function ($) {

    "use strict";

    const $workflow = $(
        "#md-calendar-section-3-workflow"
    );

    /*
     * Section 3 may not be visible.
     */
    if (!$workflow.length) {

        return;
    }

    const $save = $(
        "#md-calendar-section-3-save"
    );

    const $message = $(
        "#md-calendar-section-3-message"
    );

    const page =
        window.mdCalendarSection3Page;

    const config =
        window.mdCalendarSection3;

    const requestName =
        "section-3-final-save";

    /*
     * Retrieve the server-rendered
     * shipment and permission information.
     */
    const shipmentId = String(
        $workflow.attr("data-shipment-id") || ""
    );

    const assignmentRevision = String(
        $workflow.attr("data-assignment-revision") || ""
    );

    const canComplete = (
        $workflow.attr("data-can-complete") === "1"
    );

    let sectionComplete = (
        $workflow.attr("data-section-complete") === "1"
    );

    let requestPending = false;

    let refreshRequired = false;

    let observer = null;

    /*
     * Display a workflow message.
     *
     * Use text rather than HTML.
     */
    function showMessage(message) {

        $message.text(message || "");
    }

    /*
     * Validate the shared controller.
     */
    function hasValidPageController() {

        return (

            page &&

            typeof page.beginRequest === "function" &&

            typeof page.endRequest === "function" &&

            typeof page.requireRefresh === "function" &&

            typeof page.reloadPage === "function" &&

            typeof page.isBusy === "function"
        );
    }

    /*
     * Disable Final Save when the current
     * page state cannot be trusted.
     */
    function failClosed(message) {

        refreshRequired = true;

        $save.prop("disabled", true);

        showMessage(message);

        if (hasValidPageController()) {

            page.requireRefresh();
        }
    }

    /*
     * Validate the required HTML elements.
     */
    if (
        $workflow.length !== 1 ||
        $save.length !== 1 ||
        $message.length !== 1
    ) {

        failClosed(
            "Unable to initialise Section 3 Final Save. Please refresh the page."
        );

        return;
    }

    /*
     * Validate the server-rendered flags.
     */
    if (
        !["0", "1"].includes(
            $workflow.attr("data-can-complete")
        ) ||

        !["0", "1"].includes(
            $workflow.attr("data-section-complete")
        ) ||

        !["0", "1"].includes(
            $workflow.attr("data-questions-complete")
        ) ||

        (sectionComplete && canComplete)
    ) {

        failClosed(
            "The Section 3 workflow state is invalid. Please refresh the page."
        );

        return;
    }

    /*
     * Completed Section 3 is read-only.
     */
    if (sectionComplete) {

        $save
            .prop("disabled", true)
            .text("Saved");

        return;
    }

    /*
     * Non-assigned users cannot perform
     * the final Section 3 Save.
     */
    if (!canComplete) {

        $save.prop("disabled", true);

        return;
    }

    /*
     * Validate the existing AJAX configuration.
     */
    if (
        !config ||

        typeof config.ajax_url !== "string" ||

        !config.ajax_url ||

        typeof config.nonce !== "string" ||

        !config.nonce ||

        !hasValidPageController()
    ) {

        failClosed(
            "Section 3 Final Save configuration is unavailable. Please refresh the page."
        );

        return;
    }

    /*
     * Validate the shipment identifier
     * and unsigned assignment revision.
     */
    if (
        !/^[1-9][0-9]*$/.test(shipmentId) ||

        Number(shipmentId) > 2147483647 ||

        !/^(0|[1-9][0-9]{0,19})$/.test(
            assignmentRevision
        ) ||

        (
            assignmentRevision.length === 20 &&

            assignmentRevision >
                "18446744073709551615"
        )
    ) {

        failClosed(
            "The Section 3 shipment information is invalid. Please refresh the page."
        );

        return;
    }

    /*
     * Retrieve the eight existing
     * pre-production question containers.
     */
    const questions = [];

    for (
        let questionNo = 1;
        questionNo <= 8;
        questionNo++
    ) {

        const $question = $(
            "#md-calendar-question-" +
            questionNo
        );

        if (
            $question.length !== 1 ||

            $question.attr("data-shipment-id") !==
                shipmentId ||

            $question.attr("data-assignment-revision") !==
                assignmentRevision ||

            $question.attr("data-question-no") !==
                String(questionNo) ||

            !["0", "1"].includes(
                $question.attr("data-completed")
            )
        ) {

            failClosed(
                "Unable to validate the pre-production question containers. Please refresh the page."
            );

            return;
        }

        questions.push($question);
    }

    /*
     * Determine whether all eight questions
     * currently report successful completion.
     *
     * This is a browser-side readiness check.
     * PHP remains the final authority.
     */
    function allQuestionsComplete() {

        return questions.every(
            function ($question) {

                return (

                    $question.attr(
                        "data-completed"
                    ) === "1" &&

                    $question.attr(
                        "data-error"
                    ) !== "1" &&

                    $question.attr(
                        "data-refresh-pending"
                    ) !== "1"
                );
            }
        );
    }

    /*
     * Recalculate the Save button state.
     */
    function updateControls() {

        const questionsComplete =
            allQuestionsComplete();

        $workflow.attr(

            "data-questions-complete",

            questionsComplete ? "1" : "0"
        );

        const saveEnabled = (

            canComplete &&

            !sectionComplete &&

            !requestPending &&

            !refreshRequired &&

            !page.isBusy() &&

            questionsComplete
        );

        $save.prop(
            "disabled",
            !saveEnabled
        );

        if (sectionComplete) {

            $save.text("Saved");

        } else if (requestPending) {

            $save.text("Saving...");

        } else {

            $save.text("Save");
        }
    }

    /*
     * Preserve the server-authoritative initial
     * readiness result.
     *
     * If PHP rejected an apparently complete
     * assessment, do not override that rejection
     * using browser attributes.
     */
    const initialQuestionsComplete = (
        $workflow.attr("data-questions-complete") === "1"
    );

    const initialAllGreen = questions.every(
        function ($question) {

            return (

                $question.attr(
                    "data-completed"
                ) === "1"
            );
        }
    );

    if (
        initialAllGreen &&
        !initialQuestionsComplete
    ) {

        failClosed(
            "The saved pre-production assessment could not be validated. Please refresh the page."
        );

        return;
    }

    /*
     * Monitor changes made by the existing
     * individual question controllers.
     */
    if (
        typeof window.MutationObserver !== "function"
    ) {

        failClosed(
            "Unable to monitor Section 3 question changes. Please refresh the page."
        );

        return;
    }

    observer = new window.MutationObserver(
        function () {

            updateControls();
        }
    );

    questions.forEach(function ($question) {

        observer.observe(

            $question[0],

            {
                attributes: true,

                attributeFilter: [

                    "data-completed",

                    "data-error",

                    "data-refresh-pending"
                ]
            }
        );
    });

    /*
     * Recalculate the Save state whenever
     * the shared page controller changes
     * its interaction lock.
     */
    $(document).on(

        "mdCalendarSection3InteractionChanged.mdCalendarFinalSave",

        function () {

            updateControls();
        }
    );

    /*
     * Retrieve a safe AJAX error message.
     */
    function getErrorMessage(xhr, fallback) {

        if (
            xhr &&
            xhr.responseJSON &&
            typeof xhr.responseJSON.data === "string" &&
            xhr.responseJSON.data.trim() !== ""
        ) {

            return xhr.responseJSON.data;
        }

        return fallback;
    }

    /*
     * Validate the server's confirmed
     * successful completion response.
     */
    function validSuccessResponse(response) {

        return (

            response &&

            response.success === true &&

            response.data &&

            String(
                response.data.shipment_id
            ) === shipmentId &&

            response.data.assignment_revision ===
                assignmentRevision &&

            response.data.section_3_complete === true &&

            typeof response.data.already_completed ===
                "boolean" &&

            response.data.reload_required === true &&

            typeof response.data.message === "string"
        );
    }

    /*
     * Final Section 3 Save.
     */
    $save.on(

        "click.mdCalendarFinalSave",

        function (event) {

            event.preventDefault();

            /*
             * Recheck readiness immediately
             * before starting the request.
             */
            if (
                !canComplete ||

                sectionComplete ||

                requestPending ||

                refreshRequired ||

                page.isBusy() ||

                !allQuestionsComplete() ||

                $save.prop("disabled")
            ) {

                updateControls();

                return;
            }

            /*
            * Calendar V2 - Task 3.9.
            *
            * Require explicit confirmation before
            * permanently completing Section 3.
            */
            if (
                !window.confirm(
                    "Are you sure you want to proceed and save the Pre Production Checks. This action cannot be undone"
                )
            ) {
                return;
            }

            /*
             * Use the existing shared controller.
             *
             * Question number 0 means that
             * no individual question is excluded
             * from the unsaved-input check.
             */
            if (
                !page.beginRequest(
                    requestName,
                    0,
                    true
                )
            ) {

                updateControls();

                return;
            }

            requestPending = true;

            showMessage("");

            updateControls();

            /*
             * Submit only the required workflow
             * identifiers and existing nonce.
             *
             * PHP independently validates
             * all eight question records.
             */
            $.ajax({

                url: config.ajax_url,

                type: "POST",

                dataType: "json",

                timeout: 30000,

                data: {

                    action:
                        "md_calendar_section_3_save",

                    nonce:
                        config.nonce,

                    shipment_id:
                        shipmentId,

                    assignment_revision:
                        assignmentRevision
                }

            }).done(function (response) {

                /*
                 * A successful HTTP response alone
                 * does not establish completion.
                 */
                if (!validSuccessResponse(response)) {

                    failClosed(
                        "Unable to confirm Section 3 completion. Please refresh the page before continuing."
                    );

                    return;
                }

                /*
                 * The server has confirmed that
                 * Section 3 is formally completed.
                 */
                sectionComplete = true;

                $workflow.attr({

                    "data-section-complete": "1",

                    "data-can-complete": "0"
                });

                showMessage(
                    response.data.message
                );

                updateControls();

                /*
                 * Reuse the existing reload
                 * and scroll restoration mechanism.
                 */
                page.reloadPage();

            }).fail(function (xhr, textStatus) {

                const message = getErrorMessage(

                    xhr,

                    "Unable to save Section 3."
                );

                /*
                 * An uncertain database outcome,
                 * outdated assignment or invalid
                 * permission requires a page refresh.
                 */
                if (
                    textStatus === "timeout" ||

                    textStatus === "parsererror" ||

                    textStatus === "abort" ||

                    !xhr ||

                    xhr.status === 0 ||

                    xhr.status === 403 ||

                    xhr.status === 404 ||

                    xhr.status === 409 ||

                    xhr.status >= 500
                ) {

                    failClosed(

                        message +

                        " Please refresh the page before continuing."
                    );

                    return;
                }

                /*
                 * Only a confirmed request
                 * validation rejection is treated
                 * as recoverable without reloading.
                 */
                if (
                    xhr.status === 400 &&

                    xhr.responseJSON &&

                    xhr.responseJSON.success === false
                ) {

                    showMessage(message);

                    return;
                }

                failClosed(

                    message +

                    " Please refresh the page before continuing."
                );

            }).always(function () {

                requestPending = false;

                page.endRequest(
                    requestName
                );

                updateControls();
            });
        }
    );

    /*
     * Establish the initial dynamic
     * Save button state.
     */
    updateControls();

});
