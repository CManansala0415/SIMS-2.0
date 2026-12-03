<script setup>
import { ref, onMounted, computed } from 'vue';
import Loader from '../loaders/Loading1.vue';
import NeuLoader2 from '../loaders/NeuLoader2.vue';
import { getUserID } from "../../../routes/user.js";
import {
    addPayment,
    getTransactionDetails,
    getPaymentDetails,
    getSetSeries,
    getUsedSeries,
    getCollectionStatus,
    studentAccountChecker,
    getAdvanceDeposit,
    editAdvanceDeposit,
    voidPaymentDetails
} from "../../Fetchers.js";
import {
    pdfAutoPrint,
    pdfGenerator,
    numberToWords,
    formatDateTime,
    getDateToday,
    pesoConverter,
    getAddress
} from "../../Generators.js";
import ProvisionalReceipt from '../forms/accountingforms/ProvisionalReceipt.vue';
import OfficialReceipt from '../forms/accountingforms/OfficialReceipt.vue';

const props = defineProps({
    accountData: {
    },
    billTypeData: {
    },
    demoData: {
    },

})
const account = computed(() => {
    return props.accountData
});
const billType = computed(() => {
    return props.billTypeData
});
const demographData = computed(() => {
    return props.demoData
});

const generateDefault = ref(1)
const disabler = ref(false)
const receiptType = ref(1)
const seriesNoStart = ref('')
const seriesNoLimit = ref('')
const seriesNoActual = ref('')
const paymentMode = ref('')
const amountPaid = ref(0)
const byPassRemarks = ref('')
const amountTobePaid = ref(0)
const userID = ref(0)
const userName = ref('')
const payment = ref([])
const checking = ref(false)
const balance = ref(0)
const paid = ref(0)
const accountId = ref('')
const latestPayment = ref([])

const chequeBankName = ref('')
const chequeNo = ref('')

const bankTransferName = ref('')
const bankTransferNo = ref('')

const setValues = () => {
    amountPaid.value = account.value.by_pass ? amountTobePaid.value : 0
    chequeBankName.value = ''
    chequeNo.value = ''
    bankTransferName.value = ''
    bankTransferNo.value = ''
    amountPaidGrand.value = account.value.by_pass ? amountTobePaid.value : 0
    // addedToListAdvDepTotal.value = 0
    advanceDepositPayment.value = 0
    
    if(balance.value != 0 && !account.value.by_pass){
        document.getElementById('fullPayment').checked = false;
    }

    if(!account.value.by_pass && billType.value == 1){
        document.getElementById('advdeppayment').checked = false;
    }

}

const personName = ref('')

const receiptOrSeries = ref([])
const receiptPrSeries = ref([])
const receiptSeries = ref([])
const today = ref('');
const advanceDeposit = ref([])

onMounted(() => {
    loadData()
})

const loadData = () =>{

    paymentMode.value = ''
    amountPaid.value = 0
    amountPaidGrand.value = 0
    advanceDepositPayment.value = 0
    
    bankTransferName.value = ''
    bankTransferNo.value = ''
    paymentMode.value = ''
    chequeBankName.value = ''
    chequeNo.value = ''
    byPassRemarks.value = ''
    disabler.value = false
    
    //prevent e and negative
    // console.log(demographData.value)
    // console.log(account.value)
    document.querySelector(".amount-text").addEventListener("keypress", function (evt) {
        if (evt.which != 8 && evt.which != 0 && evt.which < 48 || evt.which > 57) {
            evt.preventDefault();
        }
    });

    today.value = getDateToday();

    checking.value = true
    // amountTobePaid.value = account.value.acr_amount? account.value.acr_amount:''
    // receiptType.value = account.value.acr_receipt? account.value.acr_receipt:''
    // paymentMode.value = account.value.acr_mode? account.value.acr_mode:''
    // amountPaid.value = account.value.acr_payment? account.value.acr_payment:''

    getUserID().then((results) => {
        userID.value = results.account.data.id
        let userfname = results.employee.emp_firstname ? results.employee.emp_firstname : ''
        let usermname = results.employee.emp_middlename ? results.employee.emp_middlename : ''
        let userlname = results.employee.emp_lastname ? results.employee.emp_lastname : ''
        let usersname = results.employee.emp_suffixname ? results.employee.emp_suffixname : ''

        userName.value = userfname + ' ' + usermname + ' ' + userlname + ' ' + usersname

        let accfname = account.value.per_firstname ? account.value.per_firstname : ''
        let accmname = account.value.per_middlename ? account.value.per_middlename : ''
        let acclname = account.value.per_lastname ? account.value.per_lastname : ''
        let accsname = account.value.per_suffixname ? account.value.per_suffixname : ''

        account.value.acr_personname ? personName.value = account.value.acr_personname : personName.value = accfname + ' ' + accmname + ' ' + acclname + ' ' + accsname

        // identify if tuition of not
        if (billType.value == 1) {
            accountId.value = account.value.acs_id
        } else {
            accountId.value = account.value.acr_id
        }

        getPaymentDetails(accountId.value, billType.value).then((results) => {
            payment.value = results.data
            let x = payment.value.slice(-1).pop()


            if (billType.value == 1) { // means tuition = 1 ,  request = 2
                balance.value = typeof x !== 'undefined' ? x.acy_balance : account.value.acs_balance
            } else {
                balance.value = typeof x !== 'undefined' ? x.acy_balance : account.value.acr_total
            }

            balance.value = Number(balance.value)
            presentBalance.value = balance.value
            // console.log('present balance:' + presentBalance.value)
            // console.log(account.value)
            presentStatus.value = account.value.acs_status
            amountTobePaid.value = balance.value.toFixed(2)

            payment.value.forEach((e) => {
                paid.value += Number(e.acy_payment)
            })


            getTransactionDetails(0, 0, '', '', '', 2, accountId.value, billType.value).then((transact) => {

                getSetSeries(userID.value).then(async (series) => {
                    receiptOrSeries.value.push(...series.or_series)
                    receiptPrSeries.value.push(...series.pr_series)
                    receiptSeries.value.push(...series.or_series, ...series.pr_series)
                    
                    getAdvanceDeposit().then(async(data)=>{
                        savingAdvDep.value = true
                        advanceDeposit.value = data
                        addedToListAdvDep.value = data
                        // set all adv and deposits sa true para ma calculate agad yung total nila and ready for use
                        addedToListAdvDep.value = data.map(item => ({
                            ...item,
                            added_to_list: true,
                            user: userID.value
                        }));
                        calculateAdvDepTotal()

                        // console.log(addedToListAdvDep.value);
                        // console.log(addedToListAdvDepTotal.value);

                        if (billType.value == 1) {
                            if (receiptOrSeries.value.length <= 0) {
                                Swal.fire({
                                    title: "Error",
                                    text: "Series not found, please setup the series first to proceed payment",
                                    icon: "error"
                                }).then(() => {
                                    // location.reload()
                                    loadData()
                                });
                            } else {
                                seriesNoStart.value = receiptOrSeries.value[0].sr_prefix + '-' + receiptOrSeries.value[0].sr_year + '-' + receiptOrSeries.value[0].sr_start
                                seriesNoLimit.value = receiptOrSeries.value[0].sr_prefix + '-' + receiptOrSeries.value[0].sr_year + '-' + receiptOrSeries.value[0].sr_end

                                let exist = await getUsedSeries(receiptOrSeries.value[0].sr_start, receiptOrSeries.value[0].sr_end, receiptOrSeries.value[0].sr_year);
                                let latestpattern = receiptOrSeries.value[0].sr_start; // default if no data found

                                if (exist.data && exist.data.length > 0) {
                                    latestpattern = Math.max(...exist.data.map(item => Number(item.acy_series_pattern)));
                                }

                                seriesNoActual.value = receiptOrSeries.value[0].sr_prefix + '-' + receiptOrSeries.value[0].sr_year + '-' + (Number(latestpattern) + 1);
                                checking.value = false
                            }
                        } else {
                            if (receiptPrSeries.value.length <= 0) {
                                Swal.fire({
                                    title: "Error",
                                    text: "Series not found, please setup the series first to proceed payment",
                                    icon: "error"
                                }).then(() => {
                                    // location.reload()
                                    loadData()
                                    checking.value=false
                                });
                            } else {
                                if (transact.data[0].acr_docstamp === 'underfined') {
                                    Swal.fire({
                                        title: "Error",
                                        text: "Unknown error occured, try again later",
                                        icon: "error"
                                    }).then(() => {
                                        // location.reload()
                                        loadData()
                                        checking.value=false
                                    });
                                } else {
                                    !transact.data[0].acr_docstamp ? receiptType.value = 2 : receiptType.value = 1
                                    seriesNoStart.value = receiptPrSeries.value[0].sr_prefix + '-' + receiptPrSeries.value[0].sr_year + '-' + receiptPrSeries.value[0].sr_start
                                    seriesNoLimit.value = receiptPrSeries.value[0].sr_prefix + '-' + receiptPrSeries.value[0].sr_year + '-' + receiptPrSeries.value[0].sr_end

                                    let exist = await getUsedSeries(receiptPrSeries.value[0].sr_start, receiptPrSeries.value[0].sr_end, receiptPrSeries.value[0].sr_year);
                                    let latestpattern = receiptPrSeries.value[0].sr_start; // default if no data found

                                    if (exist.data && exist.data.length > 0) {
                                        latestpattern = Math.max(...exist.data.map(item => Number(item.acy_series_pattern)));
                                    }

                                    seriesNoActual.value = receiptPrSeries.value[0].sr_prefix + '-' + receiptPrSeries.value[0].sr_year + '-' + (Number(latestpattern) + 1)
                                    checking.value = false

                                }
                                
                            }
                        }

                        if (account.value.by_pass) {
                            amountPaid.value = amountTobePaid.value
                        } else {
                            amountPaid.value = 0
                        }

                        savingAdvDep.value= false
                    })


                })



            })

            // console.log(account.value)
        })
    })
}


const verifyReceiptSeries = async () => {

    var startseries = ''
    var limitseries = ''
    var status = 204
    var addedpattern = ''
    var finalseries = ''
    var date = new Date();
    var curryear = date.getFullYear();
    var start = ''
    var startpattern = ''
    var end = ''
    var endpattern = ''
    var exist = ''
    var latestpattern = ''

    await getSetSeries(userID.value).then(async (results) => {

        let orseries = results.or_series
        let prseries = results.pr_series

        if (billType.value == 1) {
            startseries = orseries[0].sr_prefix + '-' + orseries[0].sr_year + '-' + orseries[0].sr_start
            limitseries = orseries[0].sr_prefix + '-' + orseries[0].sr_year + '-' + orseries[0].sr_end
        } else {
            startseries = prseries[0].sr_prefix + '-' + prseries[0].sr_year + '-' + prseries[0].sr_start
            limitseries = prseries[0].sr_prefix + '-' + prseries[0].sr_year + '-' + prseries[0].sr_end
        }

        start = startseries.split('-'); // splits by the hyphen
        startpattern = Number(start[2]); // make sure it's a number

        end = limitseries.split('-'); // splits by the hyphen
        endpattern = Number(end[2]); // make sure it's a number

        exist = await getUsedSeries(startpattern, endpattern, curryear);
        latestpattern = startpattern; // default if no data found

        if (exist.data && exist.data.length > 0) {
            latestpattern = Math.max(...exist.data.map(item => Number(item.acy_series_pattern)));
            addedpattern = latestpattern + 1
        } else {
            addedpattern = latestpattern
        }

        if ((addedpattern > endpattern) || (addedpattern < startpattern)) {
            status = 500
            Swal.fire({
                title: "Transaction Declined",
                html: `<span class="fw-bold">${start[0]}-${curryear}-${addedpattern}</span> is already out for the series sequence, try to change the series set or contact the administrator for verification`,
                icon: "warning",
                confirmButtonText: "Ok, Got it!"
            });
            disabler.value = false;
        } else {
            status = 200
            finalseries = `${start[0]}-${curryear}-${addedpattern}`;
        }

    })

    // return finalseries; // <-- this returns the value from verifyReceiptSe`ries
    return {
        series: finalseries,
        year: curryear,
        pattern: addedpattern,
        prefix: start[0],
        status: status
    };

};

const excessPayment = ref(0)
const checkCounterStatus = () => {
    var compare = parseFloat(amountTobePaid.value) - parseFloat(amountPaidGrand.value)
    if(compare < 0){
        Swal.fire({
            title: "Overpayment Detected",
            html: `The amount paid is greater than the balance. 
            This will result to generate a new advance/deposit amount from the excess payment. 
            Are you sure you want to proceed? <span class="fw-bold text-danger">This action is irreversible</span>`,
            icon: "warning",
            confirmButtonText: "Ok, Let's Proceed!",
            showCancelButton: true,
            cancelButtonColor: "#d33",
        }).then(async (result) => {
            if (result.isConfirmed) {
                // var y = Math.abs(compare)
                // excessPayment.value = Math.floor(y * 100) / 100;
                excessPayment.value = Math.abs(compare.toFixed(2))
                proceedPayment()
            }
        })
    }else{
        Swal.fire({
            title: "Payment Confirmation",
            html: `Are you sure you want to proceed with a payment of <span class="fw-bold">${pesoConverter(amountPaidGrand.value)}</span>?`,
            icon: "warning",
            confirmButtonText: "Ok, Let's Proceed!",
            showCancelButton: true,
            cancelButtonColor: "#d33",
        }).then(async (result) => {
            if (result.isConfirmed) {
                proceedPayment()
            }
        })
    }
}

const proceedPayment = () =>{
    disabler.value = true
    // checking.value = true
    Swal.fire({
        title: "Saving Updates",
        text: "Please wait while we check all transaction details.",
        allowOutsideClick: false,
        didOpen: () => {
            Swal.showLoading();
        }
    });

    getCollectionStatus().then((results) => {
        if (results.data.sett_status == 0) {
            Swal.close();
            Swal.fire({
                title: "Transaction Declined",
                html: `Counter has been set inactive during this transaction, please contact the accountant or the administrator for verification.`,
                icon: "warning",
                confirmButtonText: "Ok, Got it!"
            })
            location.reload()
        } else {
            setTimeout(() => {
                initPayment();
            }, 2000);
        }
    })
}

const updatedStatus = ref(0)
const presentStatus = ref(0)
const statusChange = ref(false)
const updatedBalance = ref(0)
const presentBalance = ref(0)
const balanceChange = ref(false)
const advanceDepositPayment = ref(0)
const balanceChecker = async(personid, enrid) =>{
    // check if may changes sa statement, it means ginalaw ng iba or ni registrar
    return studentAccountChecker(personid,enrid).then((res)=>{ 
        updatedBalance.value = res[0].acs_balance
        updatedStatus.value = res[0].acs_status

        if(res.length > 0){
            updatedBalance.value != presentBalance.value ? balanceChange.value = true : balanceChange.value = false
            updatedStatus.value != presentStatus.value ? statusChange.value = true : statusChange.value = false
        }else{
            statusChange.value = true
            balanceChange.value = true
        }

        // console.log(res[0])
        // console.log('present balance:' + presentBalance.value)
        // console.log('updated balance:' + updatedBalance.value)
        // console.log('balance change:' + balanceChange.value)

        // console.log('present status:' + presentStatus.value)
        // console.log('updated status:' + updatedStatus.value)
        // console.log('status change:' + statusChange.value)
    })
   
}

const validateAdvDep = (data) => {
    return addedToListAdvDep.value
        .filter(item => item.added_to_list === true)
        .every(item =>
            data.some(
                adv => adv.depadv_id === item.depadv_id
            )
        );
};

const initPayment = () => {
    if(billType.value == 1){
        var finalbalance =  amountTobePaid.value - amountPaidGrand.value
        if(finalbalance < 0){
            finalbalance = amountTobePaid.value // means overpayment automatic ang total payment is equal sa amount to be paid
        }
    }else{
         var finalbalance = amountTobePaid.value - amountPaid.value
    }

    // var balance = amountTobePaid.value - amountPaidGrand.value
    // console.log(finalbalance)
    // console.log(amountTobePaid.value)
    // console.log(amountPaidGrand.value)

    if (receiptType.value && paymentMode.value) {
        verifyReceiptSeries().then((seriesno) => { //activate check series
            if (seriesno.status == 200) {
                if(billType.value == 1){ // activate balance checking sa tuition
                    balanceChecker(account.value.per_id, account.value.enr_id).then(()=>{
                        if(statusChange.value == true || balanceChange.value == true){
                            Swal.fire({
                                title: "Account Changes Detected",
                                text: "This account has been modified by another user or the registrar. Please refresh the page to see the latest updates.",
                                icon: "warning",
                                confirmButtonText: "Refresh Now"
                            }).then(() => {
                                // loadData()
                                location.reload()
                            });
                        }else{
                            getAdvanceDeposit().then((advdep)=>{
                                const isValid = validateAdvDep(advdep); // if true it means walang nag bago sa ginamit na advance deposit as payment
                                if(!isValid){
                                    Swal.fire({
                                        title: "Advance / Deposit Changes Detected",
                                        text: "Advance / Deposit has been modified by another user or has been used. Please refresh the page to see the latest updates.",
                                        icon: "warning",
                                        confirmButtonText: "Refresh Now"
                                    }).then(() => {
                                        // loadData()
                                        location.reload()
                                    });     
                                }else{
                                    var x = {
                                        ...account.value,
                                        acy_accid: accountId.value,
                                        acy_mode: paymentMode.value,
                                        acy_receipt: receiptType.value,
                                        acy_payment: amountPaidGrand.value,
                                        acy_amount: amountTobePaid.value,
                                        acr_paystatus: amountTobePaid.value == finalbalance ? 2 : 1,
                                        acy_partial: amountTobePaid.value == finalbalance ? 2 : 1,
                                        acy_cashier: userID.value,
                                        acy_cashiername: userName.value,
                                        acy_balance: finalbalance,
                                        acy_billtype: billType.value,

                                        acy_series: seriesno.series,
                                        acy_series_prefix: seriesno.prefix,
                                        acy_series_year: seriesno.year,
                                        acy_series_pattern: seriesno.pattern,

                                        acy_cheque_no: chequeNo.value,
                                        acy_cheque_bank: chequeBankName.value,
                                        acy_bank_no: bankTransferNo.value,
                                        acy_transferred_bank: bankTransferName.value,
                                        acy_remarks: byPassRemarks.value,
                                        
                                        acy_overpayment: excessPayment.value? excessPayment.value:0,

                                        adv_dep:{
                                            ...addedToListAdvDep.value
                                        }

                                    }

                                    // console.log(seriesno.series)
                                    // console.log(x)

                                    latestPayment.value = x
                                    renderPayment(x)
                                }
                            })
                        }
                    })    
                }else{ // else payment for request, no need to check balance
                    var x = {
                        ...account.value,
                        acy_accid: accountId.value,
                        acy_mode: paymentMode.value,
                        acy_receipt: receiptType.value,
                        acy_payment: amountPaid.value,
                        acy_amount: amountTobePaid.value,
                        acr_paystatus: amountTobePaid.value == amountPaid.value ? 2 : 1,
                        acy_partial: amountTobePaid.value == amountPaid.value ? 2 : 1,
                        acy_cashier: userID.value,
                        acy_cashiername: userName.value,
                        acy_balance: finalbalance,
                        acy_billtype: billType.value,

                        acy_series: seriesno.series,
                        acy_series_prefix: seriesno.prefix,
                        acy_series_year: seriesno.year,
                        acy_series_pattern: seriesno.pattern,

                        acy_cheque_no: chequeNo.value,
                        acy_cheque_bank: chequeBankName.value,
                        acy_bank_no: bankTransferNo.value,
                        acy_transferred_bank: bankTransferName.value,
                        acy_remarks: byPassRemarks.value,

                    }

                    // console.log(seriesno.series)
                    // console.log(x)

                    latestPayment.value = x
                    renderPayment(x)
                }
                
            }
        });

    } else {
        // alert('Please fill out all the fields')
        Swal.close();
        Swal.fire({
            title: "Requirements",
            text: "Please fill out all the fields",
            icon: "question"
        }).then(() => {
            // location.reload()
            disabler.value = false
        });
    }


}

const renderPayment = (paymentdata) => {
    if (billType.value == 1) {
        getTransactionDetails(0, 0, '', '', '', 2, accountId.value, 1).then((results) => {
            // console.log(results.data[0].acs_status)
            // console.log(paymentdata.acs_status)
            // console.log(accountId.value)
            if (results.data[0].acs_status == paymentdata.acs_status) {
                addPayment(paymentdata).then((response) => {
                    if (response.status == 204) {
                        Swal.close();
                        Swal.fire({
                            title: "Payment Successful",
                            text: "Changes applied, preparing receipt...",
                            icon: "success",
                            confirmButtonText: "Ok, Got it!"
                        }).then(async (result) => {
                            // console.log(result)
                            // if (result.isConfirmed) {
                            // 🔄 Show loading Swal
                            // Swal.fire({
                            //     title: "Generating PDF...",
                            //     text: "Please wait while we prepare your receipt.",
                            //     allowOutsideClick: false,
                            //     didOpen: () => {
                            //         Swal.showLoading();
                            //     }
                            // });

                            // let name = "receipt" + '-' + accountId.value;
                            // let size = [6.823, 4.25];
                            // // let size = [8.5, 4.25];

                            // // Wait until PDF is generated
                            // await pdfGenerator(name, size, "landscape", 0.03);

                            // // ⏳ Keep loader for 1.5s more before closing + reloading
                            // setTimeout(() => {
                            //     Swal.close();
                            //     // location.reload();
                            // }, 1000);
                            // }  

                            // old html2pdf
                            // if (response.status == 204) {
                            //     Swal.fire({
                            //         title: "Generating PDF...",
                            //         text: "Please wait while we prepare your receipt.",
                            //         allowOutsideClick: false,
                            //         didOpen: () => Swal.showLoading()
                            //     });

                            //     let name = "receipt";
                            //     let receiptWidth = 6.823; // in inches, your receipt width

                            //     try {
                            //         const pdfBlob = await pdfAutoPrint(name, receiptWidth, "portrait", 0.5);

                            //         const pdfUrl = URL.createObjectURL(pdfBlob);
                            //         const printWindow = window.open(pdfUrl, 'PrintWindow', 'width=900,height=700');

                            //         printWindow.onload = () => {
                            //             printWindow.focus();
                            //             printWindow.print();
                            //         };

                            //     } catch (err) {
                            //         console.error(err);
                            //         Swal.fire("Error", "Failed to generate receipt.", "error");
                            //         location.reload();
                            //         return;
                            //     }

                            //     setTimeout(() => {
                            //         Swal.close();
                            //         location.reload();
                            //     }, 1000);
                            // }
                            // else {
                            //     Swal.fire({
                            //         title: "Payment Failed",
                            //         text: "Cannot proceed payment. Error occured, try again later",
                            //         icon: "question"
                            //     }).then(() => {
                            //         location.reload()
                            //     });
                            // }

                            if (response.status == 204) {
                                Swal.fire({
                                    title: "Preparing Print...",
                                    text: "Opening receipt...",
                                    allowOutsideClick: false,
                                    didOpen: () => Swal.showLoading()
                                });

                                try {
                                    const content = document.getElementById('printform').outerHTML;

                                    const printWindow = window.open('', 'PrintWindow', 'width=900,height=700');

                                    printWindow.document.write(`
                                        <html>
                                        <head>
                                            <title>Receipt</title>
                                            <style>
                                                body {
                                                    margin: 0;
                                                    padding: 0;
                                                }

                                                #printform {
                                                    width: 655px;
                                                    height: 395px;
                                                    position: relative;
                                                    font-weight: bold;
                                                    text-transform: uppercase;
                                                }

                                                span {
                                                    position: absolute;
                                                    font-size: 10px;
                                                    font-family: "Courier New", monospace;
                                                }
                                            </style>
                                        </head>
                                        <body>
                                            ${content}
                                        </body>
                                        </html>
                                    `);

                                    printWindow.document.close();

                                    printWindow.onload = () => {
                                        printWindow.focus();
                                        printWindow.print();
                                    };

                                } catch (err) {
                                    console.error(err);
                                    Swal.fire("Error", "Failed to open receipt.", "error");
                                    // return;
                                }

                                setTimeout(() => {
                                    Swal.close();
                                    location.reload();
                                    // loadData()
                                }, 1000);
                            }

                        });
                    }else if(response.status == 400){
                        Swal.close();
                        Swal.fire({
                            title: "Changes Detected",
                            text: "Changes detected on the system, please refresh the page and try again",
                            icon: "warning"
                        }).then(() => {
                            location.reload()
                        });
                    }
                    else {

                        Swal.close();
                        Swal.fire({
                            title: "Payment Failed",
                            text: "Cannot proceed payment. Error occured, try again later",
                            icon: "question"
                        }).then(() => {
                            location.reload()
                            // loadData()
                        });
                    }
                })
            } else {
                // alert('Cannot proceed payment. /n This Item is removed from registrar. Please refresh the page')
                Swal.close();
                Swal.fire({
                    title: "Changes in the system detected",
                    text: "Cannot proceed payment. This Item is removed from registrar. Please refresh the page",
                    icon: "question"
                }).then(() => {
                    location.reload()
                });
            }
        })
    } else {
        getTransactionDetails(0, 0, '', '', '', 2, accountId.value, 2).then((results) => {
            if (results.data[0].acr_status == 1) {
                addPayment(paymentdata).then(async (response) => {
                    // if (response.status == 204) {
                    //     Swal.fire({
                    //         title: "Update Successful",
                    //         text: "Changes applied, preparing receipt...",
                    //         icon: "success",
                    //         confirmButtonText: "Ok, Got it!"
                    //     }).then(async (result) => {
                    //         // console.log(result)
                    //         if (result.isConfirmed) {
                    //             // 🔄 Show loading Swal
                    //             Swal.fire({
                    //                 title: "Generating PDF...",
                    //                 text: "Please wait while we prepare your receipt.",
                    //                 allowOutsideClick: false,
                    //                 didOpen: () => {
                    //                     Swal.showLoading();
                    //                 }
                    //             });

                    //             let name = "receipt";
                    //             let size = [6.823, 4.25];
                    //             // let size = [8.5, 4.25];

                    //             // Wait until PDF is generated
                    //             await pdfGenerator(name, size, "landscape", 0.03);

                    //             // ⏳ Keep loader for 1.5s more before closing + reloading
                    //             setTimeout(() => {
                    //                 Swal.close();
                    //                 location.reload();
                    //             }, 1000);
                    //         }
                    //     });


                    // } 
                    if (response.status == 204) {
                        Swal.close();
                        Swal.fire({
                            title: "Payment Successful",
                            text: "Changes applied, preparing receipt...",
                            icon: "success",
                            confirmButtonText: "Ok, Got it!"
                        }).then(async (result) => {
                            Swal.fire({
                                title: "Generating PDF...",
                                text: "Please wait while we prepare your receipt.",
                                allowOutsideClick: false,
                                didOpen: () => Swal.showLoading()
                            });

                            let name = "receipt";
                            let receiptWidth = 6.823; // in inches, your receipt width

                            try {
                                const pdfBlob = await pdfAutoPrint(name, receiptWidth, "portrait", 0.5);

                                const pdfUrl = URL.createObjectURL(pdfBlob);
                                const printWindow = window.open(pdfUrl, 'PrintWindow', 'width=900,height=700');

                                printWindow.onload = () => {
                                    printWindow.focus();
                                    printWindow.print();
                                };

                            } catch (err) {
                                console.error(err);
                                Swal.fire("Error", "Failed to generate receipt.", "error");
                                location.reload();
                                // loadData()
                                // return;
                            }

                            setTimeout(() => {
                                Swal.close();
                                location.reload();
                                // loadData()
                            }, 1000);
                        })
                        
                    }
                    else if(response.status == 400){
                        Swal.close();
                        Swal.fire({
                            title: "Changes Detected",
                            text: "Changes detected on the system, please refresh the page and try again",
                            icon: "warning"
                        }).then(() => {
                            location.reload()
                        });
                    }
                    else {
                        Swal.fire({
                            title: "Payment Failed",
                            text: "Cannot proceed payment. Error occured, try again later",
                            icon: "question"
                        }).then(() => {
                            location.reload()
                            // loadData()
                            
                        });
                    }
                })
            } else {
                // alert('Cannot proceed payment. /n This Item is removed from registrar. Please refresh the page')
                Swal.fire({
                    title: "Changes in the system detected",
                    text: "Cannot proceed payment. This Item is removed from registrar. Please refresh the page",
                    icon: "question"
                }).then(() => {
                    location.reload()
                    // loadData()
                    
                });
            }
        })
    }

}

const addAdvDep = ref(0)
const savingAdvDep = ref(false)
const saveAdvanceDeposit = (mode, id) =>{
    // 1 add 2 edit 3 delete
    let x = {
        depadv_personid:account.value.per_id,
        depadv_enrid:account.value.enr_id,
        depadv_acsid:account.value.acs_id,
        depadv_amount:addAdvDep.value,
        depadv_user:userID.value,
        depadv_mode:mode,
        depadv_id:id? id:null
    }

    Swal.fire({
        title: "Advance Deposit Confirmatiob",
        text: "Are you sure you want to save this amount for this account?",
        icon: "warning",
        showCancelButton: true,
        confirmButtonColor: "#3085d6",
        cancelButtonColor: "#d33",
        confirmButtonText: "Yes, Im Going to save it!"
    }).then(async (result) => {

        if (result.isConfirmed) {

            savingAdvDep.value = true
            Swal.fire({
                title: "Saving Update...",
                text: "Please wait while we process your entry.",
                allowOutsideClick: false,
                didOpen: () => Swal.showLoading()
            });

            editAdvanceDeposit(x).then((res)=>{       
                if (res.status == 200) {
                    Swal.fire({
                        title: "Update Successful",
                        text: "Changes applied, refreshing the page",
                        icon: "success"
                    }).then(()=>{
                        getAdvanceDeposit().then((e)=>{
                            Swal.close();
                            advanceDeposit.value = e
                            savingAdvDep.value = false
                        })
                    });


                } else {
                    Swal.fire({
                        title: "Update Failed",
                        text: "Unknown error occured, try again later",
                        icon: "error"
                    }).then(()=>{
                        Swal.close();
                        getAdvanceDeposit().then((e)=>{
                            Swal.close();
                            advanceDeposit.value = e
                            savingAdvDep.value = false
                        })
                    });
                }
            })
        }
    })
}

const addedToListAdvDep = ref([])
const addedToListAdvDepTotal = ref(0)

const calculateAdvDepTotal = () => {
    addedToListAdvDepTotal.value = addedToListAdvDep.value.reduce(
        (total, item) => {
            if (item.added_to_list && item.depadv_status == 1) {
                return total + parseFloat(item.depadv_amount || 0);
            }
            return total;
        },
        0
    );
};

const addToList = (check, data) => {
    
    document.getElementById('advdeppayment').checked = false;

    const item = addedToListAdvDep.value.find(
        item => item.depadv_id === data.depadv_id
    );

    if (item) {
        item.added_to_list = check === 1;
    }
    resetAll()
    calculateAdvDepTotal();

    // console.log(addedToListAdvDep.value);
    // console.log(addedToListAdvDepTotal.value);

};

const resetAll = () =>{
    advanceDepositPayment.value = parseFloat(0)
    amountPaid.value = account.value.by_pass? parseFloat(amountTobePaid.value): parseFloat(0)
    amountPaidGrand.value = account.value.by_pass? parseFloat(amountTobePaid.value): parseFloat(0)
}
const amountPaidGrand = ref(0)
const computeAddedAdvDep = (check) =>{
    if(check == true){
        advanceDepositPayment.value = parseFloat(addedToListAdvDepTotal.value)
        amountPaidGrand.value = parseFloat(amountPaid.value) + parseFloat(addedToListAdvDepTotal.value)
    }else{
        amountPaidGrand.value = parseFloat(amountPaid.value)
        advanceDepositPayment.value = parseFloat(0)
    }

    // console.log(amountPaid.value)
    // console.log(amountPaidGrand.value)
    // console.log(advanceDepositPayment.value)
}

const resetDepAdv = () =>{
    if(amountPaid.value == 0){
        amountPaid.value = 0
    }
    
    advanceDepositPayment.value = parseFloat(0)
    amountPaidGrand.value = parseFloat(amountPaid.value)
    if(billType.value == 1){
        document.getElementById('advdeppayment').checked = false;
    }
    document.getElementById('fullPayment').checked = false;
}

const fullPaymentCompute = (check) =>{
    if(billType.value == 1){ //applicable lang sa tuition
        var x =  document.getElementById('advdeppayment').checked;
        var addAdvDepVal = x == true? parseFloat(addedToListAdvDepTotal.value) : 0
    }else{
        var x = false
        var addAdvDepVal = 0
    }
    
    if(check == true){
        amountPaid.value = parseFloat(amountTobePaid.value)
        amountPaidGrand.value = parseFloat(amountPaid.value) + parseFloat(addAdvDepVal)
    }else{
        amountPaid.value = parseFloat(0)
        amountPaidGrand.value = parseFloat(0)
        advanceDepositPayment.value = parseFloat(0)
    }

    if(x){
        advanceDepositPayment.value = parseFloat(addedToListAdvDepTotal.value)
    }else{
        advanceDepositPayment.value = parseFloat(0)
    }
}

const voidPayment = (data) =>{
    Swal.fire({
        title: "Void Payment Confirmation",
        html: `Are you sure you want to void this payment? This Action is <span class="fw-bold text-danger">irreversible</span>`,
        icon: "warning",
        confirmButtonText: "Ok, Let's Proceed!",
        showCancelButton: true,
        cancelButtonColor: "#d33",
    }).then(async (result) => {
        if (result.isConfirmed) {
            checking.value = true
            voidPaymentDetails(data).then((res)=>{
                if (res.status == 200) {
                    Swal.fire({
                        title: "Update Successful",
                        text: "Changes applied, refreshing the page",
                        icon: "success"
                    }).then(()=>{
                        Swal.close();
                        location.reload()
                        checking.value = false
                    });


                } else {
                    Swal.fire({
                        title: "Update Failed",
                        text: "Unknown error occured, try again later",
                        icon: "error"
                    }).then(()=>{
                        Swal.close();
                        location.reload()
                        checking.value = false
                    });
                }
            })
        }
    })
}
</script>

<template>
    <div class="d-flex flex-column justify-content-center align-items-center w-100 p-3 neu-card-inner text-dim" style="height: 770px;">
        <NeuLoader2 v-if="checking" />
        <div class="overflow-auto w-100 h-100" v-else>
            <ul class="nav nav-tabs" id="myTab" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="payment-tab" data-bs-toggle="tab" data-bs-target="#payment"
                        type="button" role="tab" aria-controls="payment" aria-selected="true">Payment</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="history-tab" data-bs-toggle="tab" data-bs-target="#history"
                        type="button" role="tab" aria-controls="history" aria-selected="false">History</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="advance-tab" data-bs-toggle="tab" data-bs-target="#advance"
                        type="button" role="tab" aria-controls="advance" aria-selected="false">Deposit / Advance</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="receipt-tab" data-bs-toggle="tab" data-bs-target="#receipt"
                        type="button" role="tab" aria-controls="receipt" aria-selected="false">Receipt</button>
                </li>
            </ul>
            <div class="tab-content" id="myTabContent">
                <div class="tab-pane fade show active" id="payment" role="tabpanel" aria-labelledby="payment-tab">
                    <form @submit.prevent="checkCounterStatus" class="p-4 text-start">
                        <!-- PAYMENT INFORMATION -->
                        <div class="mb-4">
                            <h6 class="fw-bold mb-3">
                                <font-awesome-icon icon="fa-solid fa-file-invoice-dollar" class="me-2" />
                                Payment Information
                            </h6>

                            <div class="row">

                                <div class="col-md-6 mb-3">
                                    <label class="text-xs mb-1">Series No.</label>
                                    <input class="neu-input" type="text" v-model="seriesNoActual" disabled required />
                                </div>

                                <div class="col-md-6 mb-3">
                                    <label class="text-xs mb-1">Receipt Type</label>
                                    <select class="neu-input neu-select" v-model="receiptType" disabled required>
                                        <option value="" disabled>-- Select Receipt Type --</option>
                                        <option value="1">Official (OR)</option>
                                        <option value="2">Provisional (PR)</option>
                                    </select>
                                </div>

                                <div class="col-12 mb-3">
                                    <label class="text-xs mb-1">Mode of Payment</label>
                                    <select class="neu-input neu-select" @change="setValues()" v-model="paymentMode"
                                        :disabled="balance == 0" required>
                                        <option value="" disabled>-- Select Payment Type --</option>
                                        <option value="1">Cash</option>
                                        <option value="2">Bank Transfer</option>
                                        <option value="3">Cheque</option>
                                        <option value="4">Credit</option>
                                    </select>
                                </div>

                                <div class="col-12" v-if="billType == 1">
                                    <label class="text-xs mb-1">Advance / Deposit</label>
                                    <div class="w-100 neu-card-inner d-flex flex-column justify-content-center align-items-center p-3">
                                        <div style="height: 200px; width: 100%; overflow: auto;" v-if="Object.keys(advanceDeposit).length">
                                            <div v-for="(adv, index) in advanceDeposit" class="w-100 p-3 border-0 border-bottom">
                                                <div class="form-check form-switch" v-if="adv.depadv_status != 2" >
                                                    <input class="form-check-input" type="checkbox" :id="index" checked
                                                    @change="addToList($event.target.checked ? 1 : 2, adv)">
                                                    <label class="form-check-label" :for="index">
                                                        <span class="fw-bold">{{ pesoConverter(adv.depadv_amount) }}</span> | 
                                                        {{ formatDateTime(adv.depadv_dateadded) }}
                                                    </label>
                                                </div>
                                                <div v-else>
                                                    <span>Already Spent 
                                                        <span class="fw-bold fst-italic">{{ pesoConverter(adv.depadv_amount) }}</span> on 
                                                        <span class="fw-bold fst-italic">{{ formatDateTime(adv.depadv_dateupdated) }}</span>
                                                    </span>
                                                </div>
                                            </div>
                                        </div>
                                        <div style="height: 200px; width: 100%; overflow: auto;" v-else>
                                            <div class="w-100 p-3 border-0 border-bottom">
                                                <span>No Data Found</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                            </div>
                        </div>

                        <!-- PAYMENT DETAILS -->
                        <div class="mb-4">

                            <h6 class="fw-bold mb-3">
                                <font-awesome-icon icon="fa-solid fa-credit-card" class="me-2" />
                                Payment Details
                            </h6>

                            <!-- <label class="text-xs mb-1">
                                Actual Payment
                            </label> -->

                            <div class="d-flex gap-3 align-items-center">

                                <div class="d-flex flex-column gap-1 w-75">

                                    <label for="basic-url" class="form-label">Actual Payment</label>
                                    <div class="input-group w-100 mb-2">
                                        <span class="input-group-text" id="basic-addon3">₱</span>
                                        <input type="number" class="form-control amount-text" @change="resetDepAdv()"
                                            v-model.number="amountPaid" required step="0.01" min="0" :max="amountTobePaid"
                                            :disabled="(balance == 0 || account.by_pass) && paymentMode" @input="
                                            if (amountPaid < 0) amountPaid = 0;
                                                if (amountPaid > amountTobePaid) amountPaid = amountTobePaid;
                                                ">
                                    </div>

                                    <label for="basic-url" class="form-label" v-if="billType == 1">Advance / Deposit</label>
                                    <div class="input-group w-100 mb-2" v-if="billType == 1">
                                        <span class="input-group-text" id="basic-addon3">₱</span>
                                        <input v-model.number="advanceDepositPayment" class="form-control"
                                        type="number" disabled="true" readonly="true">
                                    </div>

                                    <label for="basic-url" class="form-label">Total Payment</label>
                                    <div class="input-group w-100 mb-2">
                                        <span class="input-group-text" id="basic-addon3">₱</span>
                                        <input :value="amountPaidGrand" class="form-control" type="number" disabled="true" readonly="true">
                                    </div>
                                    
                                </div>

                                <div class="form-check d-flex align-items-center gap-2 w-75 justify-content-around">
                                    <div class="w-100">
                                        <input class="form-check-input" type="checkbox" id="fullPayment" v-if="balance != 0 && !account.by_pass"
                                            :disabled="disabler"
                                            @change="fullPaymentCompute($event.target.checked)" />

                                        <label class="form-check-label fw-semibold" for="fullPayment" v-if="balance != 0 && !account.by_pass">
                                            Full Payment
                                        </label>
                                        <label class="form-check-label fw-semibold" for="fullPayment" v-else>
                                            Total Amount
                                        </label>
                                    </div>
                                    <div class="w-100" v-if="billType == 1">
                                        <input class="form-check-input" type="checkbox" id="advdeppayment" v-if="balance != 0"
                                            :disabled="disabler || !Object.keys(advanceDeposit).length"
                                            @change="computeAddedAdvDep($event.target.checked)" />

                                        <label class="form-check-label fw-semibold" for="advdeppayment" v-if="balance != 0">
                                            Use Advance / Deposit
                                        </label>
                                    </div>
                                </div>

                            </div>

                            <small class="text-success" v-if="amountPaidGrand == amountTobePaid">
                                Paying full outstanding balance
                            </small>
                            <small class="text-success" v-else-if="amountPaidGrand > amountTobePaid">
                                Paying full outstanding balance <span class="text-dark"> but with overpayment</span>
                            </small>
                            <small class="text-warning" v-else-if="(amountPaidGrand < amountTobePaid)&&(amountPaidGrand != 0)">
                                Partial payment
                            </small>
                            <small class="text-danger" v-else>
                                Please Enter payment
                            </small>

                        </div>

                        <!-- BANK DETAILS -->

                        <div class="row mb-4" v-if="paymentMode == 2">

                            <div class="col-md-6">

                                <label class="text-xs mb-1">
                                    Bank Name
                                </label>

                                <input v-model="bankTransferName" required :disabled="balance == 0" class="neu-input"
                                    type="text" />

                            </div>

                            <div class="col-md-6">

                                <label class="text-xs mb-1">
                                    Bank Number
                                </label>

                                <input v-model="bankTransferNo" required :disabled="balance == 0" class="neu-input"
                                    type="number" />

                            </div>

                        </div>


                        <!-- CHEQUE DETAILS -->

                        <div class="row mb-4" v-if="paymentMode == 3">

                            <div class="col-md-6">

                                <label class="text-xs mb-1">
                                    Bank Name
                                </label>

                                <input v-model="chequeBankName" required :disabled="balance == 0" class="neu-input"
                                    type="text" />

                            </div>

                            <div class="col-md-6">

                                <label class="text-xs mb-1">
                                    Cheque Number
                                </label>

                                <input v-model="chequeNo" required :disabled="balance == 0" class="neu-input"
                                    type="text" />

                            </div>

                        </div>

                        <!-- PAYMENT SUMMARY -->

                        <div class="mb-4">

                            <h6 class="fw-bold mb-3">
                                <font-awesome-icon icon="fa-solid fa-chart-pie" class="me-2" />
                                Payment Summary
                            </h6>

                            <div class="row">

                                <div class="col-md-4 mb-3">

                                    <div class="payment-summary-card">

                                        <small>Amount to Pay</small>

                                        <h5>
                                            {{ pesoConverter(amountTobePaid) }}
                                        </h5>

                                    </div>

                                </div>

                                <div class="col-md-4 mb-3">

                                    <div class="payment-summary-card">

                                        <small>Amount Paid</small>

                                        <h5>
                                            {{ pesoConverter(amountPaidGrand) }}
                                        </h5>

                                    </div>

                                </div>

                                <div class="col-md-4 mb-3">

                                    <div class="payment-summary-card success">

                                        <small>Remaining Balance</small>

                                        <h5>
                                            {{ pesoConverter(amountTobePaid - amountPaidGrand) }}
                                        </h5>

                                    </div>

                                </div>

                            </div>

                        </div>

                        <!-- REMARKS -->

                        <div class="mb-4" v-if="account.by_pass">

                            <label class="text-xs mb-1">
                                Remarks
                            </label>

                            <textarea class="neu-input" style="height:180px" v-model="byPassRemarks" minlength="5"
                                required></textarea>

                        </div>

                        <!-- BUTTON -->

                        <div class="text-center">

                            <button v-if="balance != 0" class="neu-btn neu-green w-100 py-3" :disabled="disabler"
                                type="submit">

                                <font-awesome-icon icon="fa-solid fa-floppy-disk" class="me-2" />

                                Proceed Payment

                            </button>

                            <p v-if="balance == 0 && account.acr_dateupdated" class="fw-bold text-success fs-5 mb-0">

                                Payment Completed

                                <br>

                                <small>
                                    {{ account.acr_dateupdated }}
                                </small>

                            </p>

                        </div>

                    </form>
                </div>
                <div class="tab-pane fade" id="history" role="tabpanel" aria-labelledby="history-tab">
                    <div class="table-responsive d-flex flex-column justify-content-between" >
                        <div class="p-3 h-100">
                            <div class="p-3 row border-0 border-bottom" v-if="!Object.keys(payment).length">
                                <div class="col-md-12 mb-lg-0 mb-md-2 d-flex flex-column justify-content-center gap-2 align-items-center text-center">
                                    No Payment Made
                                </div>
                            </div>
                            <div class="p-3 row border-0 border-bottom" v-if="Object.keys(payment).length" v-for="(py, index) in payment">
                                <div class="col-lg-3 col-md-12 mb-lg-0 mb-md-2 d-flex flex-column justify-content-center gap-2 align-items-center">
                                    <span class="payment-mode-badge"
                                        :class="{
                                            'cash': py.acy_mode == 1,
                                            'bank': py.acy_mode == 2,
                                            'cheque': py.acy_mode == 3
                                        }">

                                        {{
                                            py.acy_mode == 1 ? 'Cash' :
                                            py.acy_mode == 2 ? 'Bank Transfer' :
                                            py.acy_mode == 3 ? 'Cheque' :
                                            'Unknown'
                                        }}

                                    </span>
                                    <span>
                                        Date of Payment: <span class="fw-bold">{{ formatDateTime(py.acy_datepaid) }}</span>
                                    </span>
                                </div>
                                <div class="col-lg-4 col-md-12 mb-lg-0 mb-md-2 d-flex flex-column justify-content-center">
                                    <div v-if="py.acy_mode == 1" class="payment-detail-box">
                                        <div class="detail-item">
                                            <font-awesome-icon icon="fa-solid fa-money-bill"></font-awesome-icon>
                                            <div>
                                                <small>Cash</small>
                                                <strong>Counter</strong>
                                            </div>
                                        </div>


                                        <div class="detail-item">
                                            <font-awesome-icon icon="fa-solid fa-cash-register"></font-awesome-icon>
                                            <div>
                                                <small>Cashier Name</small>
                                                <strong>{{ py.cashier_name || 'N/A' }}</strong>
                                            </div>
                                        </div>

                                    </div>

                                    <div v-if="py.acy_mode == 2" class="payment-detail-box">
                                        <div class="detail-item">
                                            <font-awesome-icon icon="fa-solid fa-building-columns"></font-awesome-icon>
                                            <div>
                                                <small>Bank</small>
                                                <strong>{{ py.acy_transferred_bank || 'N/A' }}</strong>
                                            </div>
                                        </div>


                                        <div class="detail-item">
                                            <font-awesome-icon icon="fa-solid fa-hashtag"></font-awesome-icon>
                                            <div>
                                                <small>Bank No.</small>
                                                <strong>{{ py.acy_bank_no || 'N/A' }}</strong>
                                            </div>
                                        </div>

                                    </div>


                                    <div v-if="py.acy_mode == 3" class="payment-detail-box">

                                        <div class="detail-item">
                                            <font-awesome-icon icon="fa-solid fa-building-columns"></font-awesome-icon>
                                            <div>
                                                <small>Cheque Bank</small>
                                                <strong>{{ py.acy_cheque_bank || 'N/A' }}</strong>
                                            </div>
                                        </div>


                                        <div class="detail-item">
                                            <font-awesome-icon icon="fa-solid fa-money-check-dollar"></font-awesome-icon>
                                            <div>
                                                <small>Cheque No.</small>
                                                <strong>{{ py.acy_cheque_no || 'N/A' }}</strong>
                                            </div>
                                        </div>

                                    </div>
                                </div>
                                <div class="col-lg-3 col-md-12 mb-lg-0 mb-md-2 d-flex flex-column justify-content-center">
                                    <span>Previous Balance:  <span class="fw-bold">{{ pesoConverter(py.acy_amount) }}</span></span>
                                    <span>Amount Paid:  -<span class="fw-bold text-danger">{{ pesoConverter(py.acy_payment) }}</span></span>
                                    <span>Remaining Balance <span class="text-success fw-bold">{{ pesoConverter(py.acy_balance) }}</span></span>
                                </div>
                                <div class="col-lg-2 col-md-12 mb-lg-0 mb-md-2 d-flex flex-column justify-content-center">
                                    <button type="button" class="p-2 neu-btn neu-red" @click="voidPayment(py)"><font-awesome-icon icon="fa-solid fa-trash" /> Void Payment</button>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mt-3 d-flex gap-1 bg-secondary-subtle p-3 justify-content-end align-content-center">
                            <span class="fw-bold">Total Amount Paid: <span class="text-success">{{ paid
                            }}</span>
                            </span>
                            <span class="fw-bold">Remaining Balance: <span class="text-danger">{{ balance.toFixed(2)
                            }}</span>
                            </span>
                        </div>
                    </div>
                </div>
                <div class="tab-pane fade" id="advance" role="tabpanel" aria-labelledby="advance-tab">
                    <div class="overflow-auto"  style="height: 700px;">
                        <!-- <table class="soa-summary-table" v-if="!savingAdvDep">
                            <thead>
                                <tr>
                                    <th colspan="2">Add Advance / Deposit</th>
                                    <th colspan="4">
                                        <div class="d-flex gap-2 w-100 align-items-center justify-content-end">
                                            <input class="neu-input" v-model="addAdvDep" placeholder="Enter Amount here..." type="number" step="0.01" min="0"
                                                oninput="this.value = Math.abs(this.value)"
                                                @focusout="
                                                    e => {
                                                        let v = Number(e.target.value);
                                                        if (v < 0) v = 0;
                                                        if (v > 999999) v = 999999;
                                                        e.target.value = v;
                                                        addAdvDep = v;
                                                    }
                                                "/>
                                            <button class="neu-btn neu-blue p-2" @click="saveAdvanceDeposit(1)" style="width:150px;">
                                                <span><font-awesome-icon  icon="fa-solid fa-plus"/> Add </span>
                                            </button>
                                        </div>
                                    </th>
                                </tr>
                                <tr>
                                    <td>Amount</td>
                                    <td>Added By</td>
                                    <td>Date Added</td>
                                    <td>Updated By</td>
                                    <td>Date Updated</td>
                                    <td>Status</td>
                                    <td>Actions</td>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="c in advanceDeposit">
                                    <td>{{ pesoConverter( c.depadv_amount) }}</td>
                                    <td>{{ c.depadv_addedby }}</td>
                                    <td>{{ formatDateTime(c.depadv_dateadded) }}</td>
                                    <td>{{ c.depadv_updatedby }}</td>
                                    <td>{{ formatDateTime(c.depadv_dateupdated) }}</td>
                                    <td>{{ c.status }}</td>
                                    <td>
                                       <div class="w-100 d-flex justify-content-around align-items-center gap-2">
                                            <button title="edit" class="neu-btn-sm neu-blue" @click="saveAdvanceDeposit(2, c.depadv_id)"><font-awesome-icon icon="fa-solid fa-wrench" /></button>
                                            <button title="delete" class="neu-btn-sm neu-red" @click="saveAdvanceDeposit(3, c.depadv_id)"><font-awesome-icon icon="fa-solid fa-trash" /></button>
                                       </div>
                                    </td>
                                </tr>
                                <tr v-if="!Object.keys(advanceDeposit).length">
                                    <td colspan="6" class="text-center fw-bold">No Data Found</td>
                                </tr>
                            </tbody>
                        </table>
                        <div v-else class="w-100 h-100 d-flex justify-content-center align-items-center">
                            <NeuLoader2/>
                        </div> -->
                        <div class="p-2 mt-3">
                            <!-- HISTORY -->
                            <div v-if="!savingAdvDep" class="d-flex flex-column gap-3">
                                <div v-for="c in advanceDeposit" :key="c.depadv_id" class="border-0 border-bottom p-3" v-if="advanceDeposit.length != 0">
                                    <div class="d-flex justify-content-around align-items-center">
                                        <div class="w-50 text-start d-flex align-items-center">
                                            <h6 class="fw-bold text-success m-0">
                                                {{ pesoConverter(c.depadv_amount) }}
                                            </h6>
                                        </div>
                                        <div class="text-muted small text-start w-75">
                                            <div>
                                                <strong>Added By:</strong>
                                                {{ c.addedby_name }}
                                            </div>
                                            <div>
                                                <strong>Date Added:</strong>
                                                {{ formatDateTime(c.depadv_dateadded) }}
                                            </div>
                                            <div>
                                                <strong>Used By:</strong>
                                                {{ c.updatedby_name? c.updatedby_name: 'N/A'  }}
                                            </div>
                                            <div>
                                                <strong>Date Used:</strong>
                                                {{ c.depadv_dateupdated? formatDateTime(c.depadv_dateupdated): 'N/A'  }}
                                            </div>
                                        </div>
                                        <div class="w-25 d-flex align-items-center">
                                            <span class="badge" :class="c.depadv_status == 1
                                                ? 'bg-success'
                                                : 'bg-secondary'">
                                                {{ c.depadv_status == 1? 'Available' : 'Used' }}
                                            </span>
                                        </div>
                                        <!-- <div class="w-25 d-flex align-items-center">
                                            <button class="neu-btn-sm neu-red" title="Delete Deposit"
                                                @click="saveAdvanceDeposit(3, c.depadv_id)">
                                                <font-awesome-icon icon="fa-solid fa-trash" />
                                            </button>
                                        </div> -->
                                    </div>
                                </div>

                                <div v-if="advanceDeposit.length == 0" class="neu-card text-center py-5 text-muted">
                                    <font-awesome-icon icon="fa-solid fa-wallet" class="fs-1 mb-3" />
                                    <br>
                                    No advance deposits have been recorded.
                                </div>

                            </div>

                            <div v-else class="py-5 d-flex justify-content-center">
                                <NeuLoader2 />
                            </div>

                        </div>
                    </div>
                </div>
                <div class="tab-pane fade" id="receipt" role="tabpanel" aria-labelledby="receipt-tab">
                    <div class="w-100 border d-flex flex-column justify-content-center align-items-center p-4 bg-secondary-subtle rounded-3">
                        <div class="mb-3 form-group">
                            <select v-model="generateDefault" class="form-select form-select-sm" :disabled="receiptType==0">
                                <option value="0" disabled>Select Receipt Type</option>
                                <option value="1">Default</option>
                                <option value="2">Generated</option>
                            </select>
                            <small v-if="receiptType==0" class="text-red-500">
                                ⚠️ Select Receipt Type First 
                            </small>
                        </div>

                        <div id="printform" class="text-uppercase border"
                            style="width: 655px; height: 395px; position: relative; overflow: hidden;">

                            <div v-if="generateDefault == 2 && receiptType == 1" style="height: 100%; width: 100%;  font-weight: bold;">
                                <OfficialReceipt :data="latestPayment" />
                            </div>
                            
                            <div v-if="generateDefault == 1 && receiptType == 1" style="height: 100%; width: 100%;  font-weight: bold;" class="times ">
                                <span style="position:absolute;top:100px; left: 65px; font-size:10px;">
                                    {{ personName }}
                                </span>
                                <span style="position:absolute;top:100px; left: 500px; font-size:10px;">
                                    {{ today }}
                                </span>
                                <span style="position:absolute;top:115px; left: 50px; font-size:10px;"> 
                                    <!-- {{
                                        [
                                        account.per_curr_home,
                                        account.currbarangayname,
                                        account.currcityname,
                                        account.currprovincename
                                        ].filter(Boolean).join(', ')
                                    }} -->
                                    {{ getAddress(account, demographData) }}
                                </span>
                                <span style="position:absolute;top:130px; left: 50px; font-size:10px;"> 
                                    {{account.per_id}}
                                </span>
                                <span style="position:absolute;top:170px; left: 160px; font-size:10px;"> 
                                    {{account.acf_desc}}
                                </span>
                                <span style="position:absolute;top:170px; left: 100px; font-size:10px;"> 
                                    {{account.acf_price}}
                                </span>
                                <span style="position:absolute;top:170px; left: 50px; font-size:10px;"> 
                                    {{account.acr_qty}}
                                </span>
                                <span style="position:absolute;top:170px; left: 590px; font-size:10px;"> 
                                    {{account.acr_total}}
                                </span>
                                <span style="position:absolute;top:280px; left: 590px; font-size:10px;"> 
                                    {{pesoConverter(amountPaid)}}
                                </span>
                                <span style="position:absolute;top:313px; left: 590px; font-size:10px;"> 
                                    {{pesoConverter(balance)}}
                                </span>
                                <span style="position:absolute;top:337px; left: 440px; font-size:10px; width: 200px;"> 
                                    {{userName}}
                                </span>
                            </div> 
                            <div v-if="generateDefault == 2 && receiptType == 2" style="height: 100%; width: 100%;">
                                <ProvisionalReceipt :data="latestPayment" />
                            </div>

                            <div v-if="generateDefault == 1 && receiptType == 2" style="height: 100%; width: 100%;  font-weight: bold;" class="times ">
                                <span style="position:absolute;top:160px; left: 280px; font-size:10px;">
                                    {{ personName }}
                                </span>
                                <span style="position:absolute;top:181px; left:280px; font-size:10px;">
                                    {{
                                        [
                                        account.per_curr_home,
                                        account.currbarangayname,
                                        account.currcityname,
                                        account.currprovincename
                                        ].filter(Boolean).join(', ')
                                    }}
                                </span>

                                <span v-if="paymentMode == 1" style="position:absolute;top:265px; left:25px; font-size:10px;">
                                    &#8369; &nbsp;{{ amountPaid }} 
                                </span>
                                <span v-if="paymentMode == 1" style="position:absolute;top:225px; left:210px; font-size:10px;">
                                    &#8369; &nbsp;{{ numberToWords(amountPaid) }} 
                                </span>
                                <span v-if="paymentMode == 1" style="position:absolute;top:250px; left:220px; font-size:10px;">
                                    &#8369; &nbsp;{{ amountPaid }} 
                                </span>

                                <span v-if="paymentMode ==  2" style="position:absolute;top:300px; left:25px; font-size:10px;">
                                    ({{ bankTransferName }}) - {{ bankTransferNo }}
                                </span>

                                <span v-if="paymentMode == 3" style="position:absolute;top:300px; left:25px; font-size:10px;">
                                    ({{ chequeBankName }}) - {{ chequeNo }}
                                </span>
                            </div>
                            

                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<style scoped>
.payment-summary-card {
    background: #edeef7;
    border-radius: 18px;
    padding: 18px;
    text-align: center;

    box-shadow:
        5px 5px 12px rgba(0, 0, 0, .08),
        -5px -5px 12px rgba(255, 255, 255, .9);
}

.payment-summary-card small {
    color: #777;
    display: block;
    margin-bottom: 6px;
}

.payment-summary-card h5 {
    margin: 0;
    font-weight: 700;
    color: #058657;
}

.payment-summary-card.success {
    background: #dff8ed;
}

.amount-text {
    font-size: 1.3rem;
    font-weight: 700;
    text-align: right;
}


.payment-mode-badge{
    display:inline-block;
    padding:6px 12px;
    border-radius:20px;
    font-size:.75rem;
    font-weight:600;
}

.payment-mode-badge.cash{
    background:#dff8ed;
    color:#058657;
}

.payment-mode-badge.bank{
    background:#e8f3ff;
    color:#0d6efd;
}

.payment-mode-badge.cheque{
    background:#fff3cd;
    color:#856404;
}

.payment-detail-box{
    display:flex;
    flex-direction:column;
    gap:8px;
    /* margin-top:8px; */
}


.detail-item{
    display:flex;
    align-items:center;
    gap:10px;

    padding:8px 12px;

    border-radius:12px;

    background:#edeef7;

    box-shadow:
        inset 2px 2px 5px rgba(0,0,0,.08),
        inset -2px -2px 5px rgba(255,255,255,.8);
}


.detail-item i{
    width:22px;
    color:#058657;
}


.detail-item small{
    display:block;
    color:#777;
    font-size:.7rem;
}

.detail-item strong{
    display:block;
    font-size:.8rem;
    color:#333;
}

.receipt-badge {
    display:inline-flex;
    align-items:center;
    gap:5px;

    padding:6px 12px;

    border-radius:20px;

    font-size:.75rem;
    font-weight:700;
}


.receipt-badge.provisional {
    background:#fff3cd;
    color:#856404;
}


.receipt-badge.official {
    background:#dff8ed;
    color:#058657;
}

.soa-summary-table {
    width:100%;
    border-collapse:separate;
    border-spacing:0 8px;
}


.soa-summary-table thead th {
    font-size:.75rem;
    text-transform:uppercase;
    color:#777;
    padding:10px;
}


.soa-summary-table tbody tr:not(.section-row) {
    background:#edeef7;
    box-shadow:
        3px 3px 8px rgba(0,0,0,.08),
        -3px -3px 8px rgba(255,255,255,.8);
}


.soa-summary-table td {
    padding:12px 15px;
}


.soa-summary-table tbody tr td:first-child {
    border-radius:12px 0 0 12px;
}


.soa-summary-table tbody tr td:last-child {
    border-radius:0 12px 12px 0;
}
</style>
