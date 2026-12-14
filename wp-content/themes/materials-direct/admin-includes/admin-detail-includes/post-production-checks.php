      <div id="postbox-toggle-5" class="md-calendar-shipments-admin-page__panel postbox pt-0 pb-0 pl-0 pr-0">
        <div class="md-calendar-shipments-admin-page__toggle-view view-5">
            <h2 class="md-calendar-shipments-admin-page__checks-heading"><strong>Shipments</strong></h2>
            <button type="button" id="toggle-5" class="md-calendar-shipments-admin-page__toggle-icon handlediv" aria-expanded="true"><span class="toggle-indicator" aria-hidden="true"></span></button>
        </div>
        <div class="md-calendar-shipments-admin-page__container md-calendar-shipments-admin-page__container-5">

        <!-- Shipments Panel -->
        <div class="md-calendar-shipments-admin-page__shipments-header">
              <p class="md-calendar-shipments-admin-page__message-submitted">You have 2000 parts remaining to set delivery date(s)</p>
            <label class="md-calendar-shipments-admin-page__checkbox-shipment-override">
                <input type="checkbox" value="overide_shipment" class="md-calendar-shipments-admin-page__checkbox-shipment-override"> Partial Shipments
            </label>
        </div>

        <br>

        <div class="md-calendar-shipments-admin-page__checks-content-col-100 flex">
            <div class="md-calendar-shipments-admin-page__shipments-input">
                <label class="md-calendar-shipments-admin-page__label">Despatch Date:</label><br>
                <input type="text" value="" placeholder="Add despatch Date" class="md-calendar-shipments-admin-page__input-3">
            </div>
            <div class="md-calendar-shipments-admin-page__shipments-input">
                <label class="md-calendar-shipments-admin-page__label">Total number of parts:</label><br>
                <input type="text" value="" placeholder="Add Total Number Of Parts" class="md-calendar-shipments-admin-page__input-3">
            </div>
            <div class="md-calendar-shipments-admin-page__shipments-input">
                <button style="margin: 1.2rem 0 0 0;" class="md-calendar-shipments-admin-page__btn-sml">Add</button>
            </div>
        </div>

        <div class="md-calendar-shipments-admin-page__checks-content-col-100 flex-wrap">
            <h3 class="md-calendar-shipments-admin-page__checks-heading-small"><strong>Override Shipment History</strong></h3>

            <!-- override Shipment Table -->
            <div style="width: 100%; overflow-x:scroll">
            <table class="calendar__table" style="min-width: 1450px;">
            <thead>
                <tr>
                    <th style="height: 64px;" class="calendar__sort">
                        <span>Order No.</span>
                        <span class="calendar__sort-icons">
                            <a href="?page=view_admin&amp;calendar__search=&amp;sort_order=ASC&amp;page_num=1"><div class="calendar__triangle-up"></div></a>
                            <a href="?page=view_admin&amp;calendar__search=&amp;sort_order=DESC&amp;page_num=1"><div class="calendar__triangle-down"></div></a>
                        </span>
                    </th>
                    <th>SKU</th>
                    <th style="width:120px;">Product Item</th>
                    <th>Merged Shipment?</th>
                    <th>Order Type</th>
                    <th>Payment Type</th>
                    <th>Qty Per Shipment</th>
                    <th>Required Despatch Date</th>
                    <th>On Backorder</th>
                    <th>View Delivery Note</th>
                    <th>View Customer Invoice</th>
                    <th style="width: 140px;">Change Status</th>
                    <th style="width: 75px;">Select Shipments</th>
                    <th>Manage Merged Shipments</th>
                    <th>Actual Despatch Date</th>
                    <th>Shipment Tracking</th>
                    <th>Shipment Tracking URL</th>
                    <th style="width:60px;">More Info</th>
                    <th>Delete</th>
                                        
                </tr>
            </thead>
            <tbody>
                <tr>
                            <td style="background: #ff9a9a;">60626</td>
                            <td style="background: #ff9a9a;">93449</td>
                            <td style="background: #ff9a9a;">T-Pad 1500 - A0 - 0.23mm | Universal Science (part 2 of 2)</td>
                            <td style="background: #ff9a9a;">NO</td>
                            <td style="background: #ff9a9a;">Delivery Options Order</td>
                            <td style="background: #ff9a9a;">Credit Account</td>
                            <td style="background: #ff9a9a;">50</td>
                            <td style="background: #ff9a9a;">27th November 2026</td>
                            <td style="background: #ff9a9a;">NO</td>
                            <td style="background: #ff9a9a;"><i class="fa-regular fa-circle-xmark"></i></td>
                            <td class="calendar__btn-bg" style="background: #ff9a9a;"><i class="fa-regular fa-circle-xmark"></i></td>
                            <td class="calendar__btn-bg" style="background: #ff9a9a;">
                            <select class="calendar__select-status" name="status">
                            <option value="pending" selected="">Pending</option>
                            <option value="made">Made</option>
                            <option value="dispatch">Dispatch</option>
                            </select>
				            <a class="calender__btn-update" href="/wp-admin/admin.php?page=view_admin&amp;calendar__search=&amp;Search=search">Update</a>
			                </td>
			                <td style="background: #ff9a9a;"></td>
                            <td class="calendar__btn-bg calender__column-flex" style="background: #ff9a9a;"></td>
                            <td class="calendar__btn-bg calender__column-flex" style="background: #ff9a9a;">
                            	<input type="text" style="width: 80px" class="datepicker pdf-despatch-date-input calendar__datepicker hasDatepicker" data-id="660" value="" id="dp1795010635066">
                            </td>
                            <td class="calendar__btn-bg calender__column-flex" style="background: #ff9a9a;"><i class="fa-regular fa-circle-xmark"></i></td>
                            <td class="calendar__btn-bg calender__column-flex" style="background: #ff9a9a;"><i class="fa-regular fa-circle-xmark"></i></td>
                            <td class="calendar__btn-bg calender__column-flex" style="background: #ff9a9a;">
                            <a href="https://materials-direct.local/wp-admin/admin.php?page=shipment_details&amp;id=660">
                                Click Here
                            </a>
                            </td>
                            <td class="calendar__btn-bg calender__column-flex" style="background: #ff9a9a;">
                                <button type="submit" name="Delete" class="calendar__item-delete"><i class="fa-solid fa-trash"></i></button>
                            </td>
                </tr>
                <tr>
                            <td style="background: #ff9a9a;">60626</td>
                            <td style="background: #ff9a9a;">93449</td>
                            <td style="background: #ff9a9a;">T-Pad 1500 - A0 - 0.23mm | Universal Science (part 2 of 2)</td>
                            <td style="background: #ff9a9a;">NO</td>
                            <td style="background: #ff9a9a;">Delivery Options Order</td>
                            <td style="background: #ff9a9a;">Credit Account</td>
                            <td style="background: #ff9a9a;">50</td>
                            <td style="background: #ff9a9a;">27th December 2026</td>
                            <td style="background: #ff9a9a;">NO</td>
                            <td style="background: #ff9a9a;"><i class="fa-regular fa-circle-xmark"></i></td>
                            <td class="calendar__btn-bg" style="background: #ff9a9a;"><i class="fa-regular fa-circle-xmark"></i></td>
                            <td class="calendar__btn-bg" style="background: #ff9a9a;">
                            <select class="calendar__select-status" name="status">
                            <option value="pending" selected="">Pending</option>
                            <option value="made">Made</option>
                            <option value="dispatch">Dispatch</option>
                            </select>
				            <a class="calender__btn-update" href="/wp-admin/admin.php?page=view_admin&amp;calendar__search=&amp;Search=search">Update</a>
			                </td>
			                <td style="background: #ff9a9a;"></td>
                            <td class="calendar__btn-bg calender__column-flex" style="background: #ff9a9a;"></td>
                            <td class="calendar__btn-bg calender__column-flex" style="background: #ff9a9a;">
                            	<input type="text" style="width: 80px" class="datepicker pdf-despatch-date-input calendar__datepicker hasDatepicker" data-id="661" value="" id="dp1795010635066">
                            </td>
                            <td class="calendar__btn-bg calender__column-flex" style="background: #ff9a9a;"><i class="fa-regular fa-circle-xmark"></i></td>
                            <td class="calendar__btn-bg calender__column-flex" style="background: #ff9a9a;"><i class="fa-regular fa-circle-xmark"></i></td>
                            <td class="calendar__btn-bg calender__column-flex" style="background: #ff9a9a;">
                            <a href="https://materials-direct.local/wp-admin/admin.php?page=shipment_details&amp;id=660">
                                Click Here
                            </a>
                            </td>
                            <td class="calendar__btn-bg calender__column-flex" style="background: #ff9a9a;">
                                <button type="submit" name="Delete" class="calendar__item-delete"><i class="fa-solid fa-trash"></i></button>
                            </td>
                </tr>
            </tbody>
            </table>
            </div>

            
        </div>

        </div>
    </div>

    <!-- End Shipments Panel -->
  
  <!-- POST Poduction Checks Panel -->
    <div id="postbox-toggle-4" class="md-calendar-shipments-admin-page__panel postbox" style="padding: 0;">

            <div class="md-calendar-shipments-admin-page__toggle-view view-4">
                <h2 class="md-calendar-shipments-admin-page__cofc-heading"><strong>Post Production Checks 1</strong><span class="md-calendar-shipments-admin-page__cofc-heading-small"><i class="fa-solid fa-truck md-calendar-shipments-admin-page__cofc-icon"></i> Shipment Date: 27th November 2026</span><span class="md-calendar-shipments-admin-page__cofc-heading-small"><i class="fa-solid fa-circle-info md-calendar-shipments-admin-page__cofc-icon"></i> Quantity: 1000</span></h2>
                <button type="button" id="toggle-4" class="md-calendar-shipments-admin-page__toggle-icon handlediv" aria-expanded="true"><span class="toggle-indicator" aria-hidden="true"></span></button>
            </div>

            <div class="md-calendar-shipments-admin-page__container md-calendar-shipments-admin-page__container-4">
                <div style="overflow:scroll; padding:0;">


                    <!-- Check 1 -->
                    <div class="md-calendar-shipments-admin-page__checks md-calendar-shipments-admin-page__checks-red">
                        <div class="md-calendar-shipments-admin-page__checks-number-red">1</div>
                            <div class="md-calendar-shipments-admin-page__checks-content">

                                <div class="md-calendar-shipments-admin-page__checks-content-col-50">
                                    <label class="md-calendar-shipments-admin-page__label-fw">Quantity of materials used in stock units:</label>
                                    <input type="text" name="" value="" class="md-calendar-shipments-admin-page__input-2">
                                </div>
                                <div class="md-calendar-shipments-admin-page__checks-content-col-50">
                                    <label class="md-calendar-shipments-admin-page__label-fw">How many stock units on shelf?</label>
                                    <input type="text" name="" value="" class="md-calendar-shipments-admin-page__input-2">
                                </div>
                                <div class="md-calendar-shipments-admin-page__checks-content-col-50">
                                    <label class="md-calendar-shipments-admin-page__label-fw">Have you adjusted Sage to match stock</label>
                                    <input type="radio" id="yes" name="material_correct" value="Yes">
                                    <label class="yes" for="yes">Yes</label>
                                    <input type="radio" id="no" name="material_correct" value="No">
                                    <label class="no" for="no">No</label>
                                    <!-- <input type="text" name="" value="" class="md-calendar-shipments-admin-page__input-2"> -->
                                </div>
                                <div class="md-calendar-shipments-admin-page__checks-content-col-50">
                                    <label class="md-calendar-shipments-admin-page__label-fw">How many stock units on Sage after adjustments?</label>
                                    <input type="text" name="" value="" class="md-calendar-shipments-admin-page__input-2">
                                </div>

                            </div>

                            <div class="md-calendar-shipments-admin-page__checks-submit"><button class="md-calendar-shipments-admin-page__btn">Submit</button></div>
                            <div class="md-calendar-shipments-admin-page__checks-status-red"><i class="fa-solid fa-circle-xmark"></i></div>
                    </div>
                    <!-- End check 1 -->

                    <!-- Check 2 -->
                    <div class="md-calendar-shipments-admin-page__checks md-calendar-shipments-admin-page__checks-red">
                        <div class="md-calendar-shipments-admin-page__checks-number-red">2</div>
                        <div class="md-calendar-shipments-admin-page__checks-content">

                                <div class="md-calendar-shipments-admin-page__checks-content-col-input">
                                        <div class="md-calendar-shipments-admin-page__checks-content-col-66 flex md-calendar-shipments-admin-page__max-width">
                                            <div class="md-calendar-shipments-admin-page__checks-content-col-50"><p>Is material thickness correct?</p></div>
                                            <div class="md-calendar-shipments-admin-page__checks-content-col-50 flex-center">
                                                <input type="radio" id="yes" name="material_correct" value="Yes">
                                                <label class="yes" for="yes">Yes</label>
                                                <input type="radio" id="no" name="material_correct" value="No">
                                                <label class="no" for="no">No</label>
                                            </div>
                                        </div>

                                        <div class="md-calendar-shipments-admin-page__checks-content-col-33 flex-center">
                                        </div>
                                </div>

                                <div class="md-calendar-shipments-admin-page__checks-content-col-result">
                                    
                                </div>

                        </div>

                        <div class="md-calendar-shipments-admin-page__checks-submit"><button class="md-calendar-shipments-admin-page__btn">Submit</button></div>
                        <div class="md-calendar-shipments-admin-page__checks-status-red"><i class="fa-solid fa-circle-xmark"></i></div>
                    </div>
                    <!-- End check 2 -->

                    <!-- Check 3 -->
                    <div class="md-calendar-shipments-admin-page__checks md-calendar-shipments-admin-page__checks-red md-calendar-shipments-admin-page__border-last">
                        <div class="md-calendar-shipments-admin-page__checks-number-red">3</div>
                            <div class="md-calendar-shipments-admin-page__checks-content">

                                    <div class="md-calendar-shipments-admin-page__checks-content-col-input">
                                            <div class="md-calendar-shipments-admin-page__checks-content-col-66 flex md-calendar-shipments-admin-page__max-width">

                                                <div class="md-calendar-shipments-admin-page__checks-content-col-100">
                                                    <label class="md-calendar-shipments-admin-page__label-fw">Post Production checker:</label>
                                                    <select class="md-calendar-shipments-admin-page__select">
                                                        <option selected>Add Checker</option>
                                                        <option>Paul Simpson</option>
                                                    </select>
                                                </div>

                                            </div>
                                    </div>

                                    <div class="md-calendar-shipments-admin-page__checks-content-col-result-2">
                                        <p class="md-calendar-shipments-admin-page__message-submitted"><strong>Post Production Checker:</strong> paulss@materials-direct.com <a href="#"><i class="fa-solid fa-trash md-calendar-shipments-admin-page__message-submitted-icon"></i></a></p>
                                    </div>

                            </div>

                            <div class="md-calendar-shipments-admin-page__checks-submit"><button class="md-calendar-shipments-admin-page__btn">Submit</button></div>
                            <div class="md-calendar-shipments-admin-page__checks-status-red"><i class="fa-solid fa-circle-xmark"></i></div>
                    </div>
                    <!-- End check 3 -->

                    <br>
                    <div class="md-calendar-shipments-admin-page__btn-save-container"><button class="md-calendar-shipments-admin-page__btn-save">Save</button></div> 

                </div>
            </div>
    </div>



      <!-- POST Poduction Checks Panel -->
    <div id="postbox-toggle-6" class="md-calendar-shipments-admin-page__panel postbox" style="padding: 0;">

            <div class="md-calendar-shipments-admin-page__toggle-view view-6">
                <h2 class="md-calendar-shipments-admin-page__cofc-heading"><strong>Post Production Checks 2</strong><span class="md-calendar-shipments-admin-page__cofc-heading-small"><i class="fa-solid fa-truck md-calendar-shipments-admin-page__cofc-icon"></i> Shipment Date: 27th December 2026</span><span class="md-calendar-shipments-admin-page__cofc-heading-small"><i class="fa-solid fa-circle-info md-calendar-shipments-admin-page__cofc-icon"></i> Quantity: 1000</span></h2>
                <button type="button" id="toggle-6" class="md-calendar-shipments-admin-page__toggle-icon handlediv" aria-expanded="true"><span class="toggle-indicator" aria-hidden="true"></span></button>
            </div>

            <div class="md-calendar-shipments-admin-page__container md-calendar-shipments-admin-page__container-6">
                <div style="overflow:scroll; padding:0;">



                    <!-- Check 1 -->
                    <div class="md-calendar-shipments-admin-page__checks md-calendar-shipments-admin-page__checks-red">
                        <div class="md-calendar-shipments-admin-page__checks-number-red">1</div>
                            <div class="md-calendar-shipments-admin-page__checks-content">

                                <div class="md-calendar-shipments-admin-page__checks-content-col-50">
                                    <label class="md-calendar-shipments-admin-page__label-fw">Quantity of materials used in stock units:</label>
                                    <input type="text" name="" value="" class="md-calendar-shipments-admin-page__input-2">
                                </div>
                                <div class="md-calendar-shipments-admin-page__checks-content-col-50">
                                    <label class="md-calendar-shipments-admin-page__label-fw">How many stock units on shelf?</label>
                                    <input type="text" name="" value="" class="md-calendar-shipments-admin-page__input-2">
                                </div>
                                <div class="md-calendar-shipments-admin-page__checks-content-col-50">
                                    <label class="md-calendar-shipments-admin-page__label-fw">Have you adjusted Sage to match stock</label>
                                    <input type="radio" id="yes" name="material_correct" value="Yes">
                                    <label class="yes" for="yes">Yes</label>
                                    <input type="radio" id="no" name="material_correct" value="No">
                                    <label class="no" for="no">No</label>
                                    <!-- <input type="text" name="" value="" class="md-calendar-shipments-admin-page__input-2"> -->
                                </div>
                                <div class="md-calendar-shipments-admin-page__checks-content-col-50">
                                    <label class="md-calendar-shipments-admin-page__label-fw">How many stock units on Sage after adjustments?</label>
                                    <input type="text" name="" value="" class="md-calendar-shipments-admin-page__input-2">
                                </div>

                            </div>

                            <div class="md-calendar-shipments-admin-page__checks-submit"><button class="md-calendar-shipments-admin-page__btn">Submit</button></div>
                            <div class="md-calendar-shipments-admin-page__checks-status-red"><i class="fa-solid fa-circle-xmark"></i></div>
                    </div>
                    <!-- End check 1 -->

                    <!-- Check 2 -->
                    <div class="md-calendar-shipments-admin-page__checks md-calendar-shipments-admin-page__checks-red">
                        <div class="md-calendar-shipments-admin-page__checks-number-red">2</div>
                        <div class="md-calendar-shipments-admin-page__checks-content">

                                <div class="md-calendar-shipments-admin-page__checks-content-col-input">
                                        <div class="md-calendar-shipments-admin-page__checks-content-col-66 flex md-calendar-shipments-admin-page__max-width">
                                            <div class="md-calendar-shipments-admin-page__checks-content-col-50"><p>Is material thickness correct?</p></div>
                                            <div class="md-calendar-shipments-admin-page__checks-content-col-50 flex-center">
                                                <input type="radio" id="yes" name="material_correct" value="Yes">
                                                <label class="yes" for="yes">Yes</label>
                                                <input type="radio" id="no" name="material_correct" value="No">
                                                <label class="no" for="no">No</label>
                                            </div>
                                        </div>

                                        <div class="md-calendar-shipments-admin-page__checks-content-col-33 flex-center">
                                        </div>
                                </div>

                                <div class="md-calendar-shipments-admin-page__checks-content-col-result">
                                    
                                </div>

                        </div>

                        <div class="md-calendar-shipments-admin-page__checks-submit"><button class="md-calendar-shipments-admin-page__btn">Submit</button></div>
                        <div class="md-calendar-shipments-admin-page__checks-status-red"><i class="fa-solid fa-circle-xmark"></i></div>
                    </div>
                    <!-- End check 2 -->

                    <!-- Check 3 -->
                    <div class="md-calendar-shipments-admin-page__checks md-calendar-shipments-admin-page__checks-red md-calendar-shipments-admin-page__border-last">
                        <div class="md-calendar-shipments-admin-page__checks-number-red">3</div>
                            <div class="md-calendar-shipments-admin-page__checks-content">

                                    <div class="md-calendar-shipments-admin-page__checks-content-col-input">
                                            <div class="md-calendar-shipments-admin-page__checks-content-col-66 flex md-calendar-shipments-admin-page__max-width">

                                                <div class="md-calendar-shipments-admin-page__checks-content-col-100">
                                                    <label class="md-calendar-shipments-admin-page__label-fw">Post Production checker:</label>
                                                    <select class="md-calendar-shipments-admin-page__select">
                                                        <option selected>Add Checker</option>
                                                        <option>Paul Simpson</option>
                                                    </select>
                                                </div>

                                            </div>
                                    </div>

                                    <div class="md-calendar-shipments-admin-page__checks-content-col-result-2">
                                        <p class="md-calendar-shipments-admin-page__message-submitted"><strong>Post Production Checker:</strong> paulss@materials-direct.com <a href="#"><i class="fa-solid fa-trash md-calendar-shipments-admin-page__message-submitted-icon"></i></a></p>
                                    </div>

                            </div>

                            <div class="md-calendar-shipments-admin-page__checks-submit"><button class="md-calendar-shipments-admin-page__btn">Submit</button></div>
                            <div class="md-calendar-shipments-admin-page__checks-status-red"><i class="fa-solid fa-circle-xmark"></i></div>
                    </div>
                    <!-- End check 3 -->
                    <br>
                    <div class="md-calendar-shipments-admin-page__btn-save-container"><button class="md-calendar-shipments-admin-page__btn-save">Save</button></div>

                </div>
            </div>
    </div>
