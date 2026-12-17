<script setup>
import { ref, computed, onMounted, watch } from "vue"
import AccountingPaymentModal from "../modal/AccountingPaymentModal.vue"
import statementOfAccount from "../forms/accountingforms/statementOfAccount.vue"
import { getStudentAccount, getPaymentDetails, getScholarshipDetails, getDemograph, getOtherChargesDetails, getSubjectRate, studentAssessment,
    getAccountsFee,
    dateFormatterWord, studentAssessmentSOA, getEnrolleeID, studentAccountChecker
 } from "../../Fetchers.js"
import { pesoConverter,formatDateTime, pdfGenerator, pdfAutoPrint } from "../../Generators.js"
import NeuLoader2 from "../loaders/NeuLoader2.vue"
import { FontAwesomeIcon } from "@fortawesome/vue-fontawesome"

/* ───────────── props ───────────── */
const props = defineProps({
    personId: {},
    userId: {},
    modeId: {},
    personData: {},
})

const personID = computed(() => props.personId)
const personDetails = computed(() => props.personData)
const modeID = computed(() => props.modeId)

/* ───────────── state ───────────── */
const preLoading = ref(true)

const studentAccount = ref([])     // RAW billing rows (never mutate)
const studentSettlement = ref([])
const studentPayment = ref([])

const selectedAcsId = ref("")

const showPaymentModal = ref(false)

const userID = computed(() => {
    return props.userId
});

/* ───────────── totals ───────────── */
const currentDate = new Date();
const totalPayment = ref(0)
const totalLecCost = ref(0)
const totalLabCost = ref(0)
const totalMiscCost = ref(0)
const totalCustomItemCost = ref(0)
const totalFixedDiscount = ref(0)
const totalPercentDiscount = ref(0)
const totalFixedOtherCharges = ref(0)
const totalPercentOtherCharges = ref(0)
const totalDiscount = ref(0)
const grandTotal = ref(0)
const forwardedBalance = ref(0)
const totalTuition = ref(0)
const prelimAmount = ref(0)
const midtermAmount = ref(0)
const preFinalAmount = ref(0)
const finalAmount = ref(0)
const prelimBalanceAmount = ref(0)
const midtermBalanceAmount = ref(0)
const preFinalBalanceAmount = ref(0)
const finalBalanceAmount = ref(0)
const soaStatus = ref(false)
const studentSettlements = ref([])
const scholarshipDetails = ref([])
const otherChargesDetails = ref([])
const studentAccountSubjects = ref([])
const totalTuionFeeNodeduction = ref(0)
const deductionFromSoa = ref(0)
const studentAccounts = ref([])
const selectedAccountHeader = ref('')
const filteredStudentAccount = ref([])
const filteredStudentSettlement = ref([])
const totalCharges = ref(0)
const demograph = ref([])
const fees = ref([])
const paymentDetails = ref([])
const amountOld = ref(0)
const oldBalance = ref(0)
const accountRes = ref([])

const resetSOAData = () => {
    totalPayment.value = 0
    totalLecCost.value = 0
    totalLabCost.value = 0
    totalMiscCost.value = 0
    totalCustomItemCost.value = 0
    totalFixedDiscount.value = 0
    totalPercentDiscount.value = 0
    totalFixedOtherCharges.value = 0
    totalPercentOtherCharges.value = 0
    totalDiscount.value = 0
    grandTotal.value = 0
    forwardedBalance.value = 0
    totalTuition.value = 0
    prelimAmount.value = 0
    midtermAmount.value = 0
    preFinalAmount.value = 0
    finalAmount.value = 0
    prelimBalanceAmount.value = 0
    midtermBalanceAmount.value = 0
    preFinalBalanceAmount.value = 0
    finalBalanceAmount.value = 0
    soaStatus.value = false

    filteredItemsMisc.value = []
    filteredMisc.value = []
    studentSettlements.value = []
    scholarshipDetails.value = []
    otherChargesDetails.value = []
    studentAccountSubjects.value = []
    studentAccounts.value = []
    filteredStudentAccount.value = []
    filteredStudentSettlement.value = []
    demograph.value = []
    fees.value = []

    totalTuionFeeNodeduction.value = 0
    deductionFromSoa.value = 0
    totalCharges.value = 0

    selectedAccountHeader.value = ''
    searchItem.value = ''

    othersDesc.value = ''
    othersType.value = 1
    othersValue.value = 0
    deducDesc.value = ''
    deducValue.value = 0
    schoDesc.value = ''
    schoType.value = ''
    schoValue.value = 0

}

const assessing = ref(false)
onMounted(async () => {
    let brgyid = personDetails.value.per_curr_barangay
    getDemograph(1, brgyid).then(async(res)=>{ // load the address first to maintain time 1 means fetch a barangay
        demograph.value = res

        await loadData()
        preLoading.value = true

    })
    
})

const booter = async () => {
    getAccountsFee().then((res)=>{ 
        fees.value = res.data
    })
}
const loadData = async ()=>{
     try {
        await booter().then(() => {
            getStudentAccount(personID.value).then((res)=>{ // load the address first to maintain time
                accountRes.value = res

                if (accountRes.value.student_account.length === 0) {
                    Swal.fire({
                        title: "No Billing Items Found",
                        text: "This student has no billing items, please check the enrollment status.",
                        icon: "warning",
                        confirmButtonText: "Ok, Got it!"
                    }).then(() => {
                        Swal.close()
                        preLoading.value = false
                    });

                }else{
                    studentAccounts.value = groupByAcsIdArray(accountRes.value.student_account)
                    // studentAccounts.value = groupByAcsIdArray(
                    //     accountRes.value.student_account,
                    //     accountRes.value.student_settlement
                    // )
                    
                    studentSettlements.value = accountRes.value.student_settlement || []
                    selectedAcsId.value = studentAccounts.value[Object.keys(studentAccounts.value).length-1].soa_acsid ? studentAccounts.value[Object.keys(studentAccounts.value).length-1].soa_acsid : ''
                    studentAccountSubjects.value = accountRes.value.student_account.filter((e)=>{
                        if(e.soa_subjid != null){
                            return e
                        }
                    })

                   
                    // get yung enrollee id nung latest account and first item sa list
                    var account = studentAccounts.value.find(
                        a => a.soa_acsid == selectedAcsId.value
                    );

                    if (account && account.items.length > 0) {
                        enrolleeID.value = account.items[0].soa_enrid;
                    }

                    presentBalance.value = studentSettlements.value.find(e => e.acs_id == selectedAcsId.value)?.acs_balance ?? 0;
                    presentStatus.value = studentSettlements.value.find(e => e.acs_id == selectedAcsId.value).acs_status;

                    balanceChecker().then(()=>{
                        loadAccount()
                    }) // get ang assign yung present balance para if may changes habang nakaopen to madetect sa loadaccount
                    
                }
            })
        })
    }
    catch (err) {
        Swal.fire({
            icon: "error",
            title: "Oops...",
            text: "Something went wrong!",
            footer: '<a href="#" disabled>Have you checked your internet connection?</a>'
        }).then(() => {
            preLoading.value = false
            emit('doneLoading', false)
        });
    }
}

const groupByAcsIdArray = (rows) => {
    const map = {}

    rows.forEach(row => {
        const key = row.soa_acsid
        if (!map[key]) map[key] = []
        map[key].push(row)
    })

    return Object.entries(map).map(([acsid, items]) => ({
        soa_acsid: Number(acsid),
        items
    }))
}
// group kasama yung blank items
// const groupByAcsIdArray = (accounts, settlements) => {
//     const map = {}

//     // Group account rows by soa_acsid
//     accounts.forEach(account => {
//         const key = account.soa_acsid

//         if (!map[key]) map[key] = []
//         map[key].push(account)
//     })

//     // Create a group for every settlement
//     return settlements.map(settlement => ({
//         soa_acsid: settlement.acs_id,
//         items: map[settlement.acs_id] ?? []
//     }))
// }

const assessed = ref(false)
const subjectsOnly = ref([])
const miscOnly = ref([])
const deductionOnly = ref([])

const updatedBalance = ref(0)
const presentBalance = ref(0)
const balanceChange = ref(false)

const updatedStatus = ref(0)
const presentStatus = ref(0)
const statusChange = ref(false)

const assessedStatus = ref(false)
const dateAssessed = ref('')
const assessedBy = ref('')

const balanceChecker = async() =>{
    // check if may changes sa statement, it means ginalaw ng iba or ni registrar
    return studentAccountChecker(personID.value,selectedAcsId.value).then((res)=>{ 
        updatedBalance.value = res[0].acs_balance
        updatedStatus.value = res[0].acs_status
        assessedStatus.value = res[0].acs_assessed
        dateAssessed.value = res[0].acs_dateassessed
        assessedBy.value = res[0].assessedby_name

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

const loadAccount = async () =>{

    assessing.value = true
    enrolleeID.value = selectedAcsId.value // since magkamukha naman sila
    const [scholarshipRes, otherChargesRes] = await Promise.all([
        getScholarshipDetails(personID.value, enrolleeID.value),
        getOtherChargesDetails(personID.value, enrolleeID.value)
    ])

    

    forwardedBalance.value = accountRes.value.student_settlement.reduce(
        (total, e) => total + (e.acs_status != 1 ? parseFloat(e.acs_balance || 0) : 0),
        0
    );

    scholarshipDetails.value = scholarshipRes.joined.map(e => ({
        ...e,
        sch_total: e.sch_type == 1 ? e.sch_value / 100 : e.sch_value
    }))

    otherChargesDetails.value = otherChargesRes.joined.map(e => ({
        ...e,
        oth_total: e.oth_type == 2 ? e.oth_value / 100 : e.oth_value
    }))

    let data1 = studentSettlements.value.filter((e)=>{
        if(e.acs_id == selectedAcsId.value){
            return e
        }
    })

    filteredStudentSettlement.value = data1[0]

    let data2 = studentAccounts.value.filter((e)=>{
        if(e.soa_acsid == selectedAcsId.value){
            return e
        }
    })


    filteredStudentAccount.value = data2[0].items

    let payData = []
    payData = await getPaymentDetails(filteredStudentAccount.value[0].soa_acsid, 1) //assign payment values here
    paymentDetails.value = payData.data

    //set data for headers
    selectedAccountHeader.value = filteredStudentAccount.value[0]
    enrolleeID.value = selectedAccountHeader.value.soa_enrid
    studentAccount.value = filteredStudentAccount.value
    // soaStatus.value = studentAccount.value.some(i => i.soa_status === 3)

    soaStatus.value = studentSettlements.value.find(e =>
        e.acs_id == selectedAcsId.value
    )?.acs_status;

    assessed.value = studentSettlements.value.find(e =>
        e.acs_id == selectedAcsId.value
    )?.acs_assessed;

    console.log(assessed.value)

    amountOld.value = studentSettlements.value[0].acs_amount
    oldBalance.value = studentSettlements.value[0].acs_balance

    //for viewing in tabs
    subjectsOnly.value = studentAccount.value.filter((e)=>{
        if(e.soa_subjid != null){
            return e
        }
    })

    // 3 items, 4 discount
    miscOnly.value = studentAccount.value.filter((e)=>{
        if(e.soa_subjid == null && e.soa_custype != 4){
            return e
        }
    })


    deductionOnly.value = studentAccount.value.filter((e)=>{
        if(e.soa_subjid == null && e.soa_custype == 4){
            return e
        }
    })


    filteredMisc.value = miscOnly.value
    filteredOthers.value = otherChargesDetails.value


    fees.value = fees.value.map((e) => {
        return {
            soa_desc: e.acf_desc,
            soa_itemid: e.acf_id,
            soa_price: e.acf_price,

            soa_acsid: miscOnly.value[0].soa_acsid,
            soa_actid: miscOnly.value[0].soa_actid,
            soa_course: miscOnly.value[0].soa_course,
            soa_curriculum: miscOnly.value[0].soa_curriculum,
            soa_dateenrolled: miscOnly.value[0].soa_dateenrolled,
            soa_enrid: miscOnly.value[0].soa_enrid,
            soa_enrolledby: miscOnly.value[0].soa_enrolledby,
            soa_gradelvl: miscOnly.value[0].soa_gradelvl,
            soa_headerid: miscOnly.value[0].soa_headerid,
            soa_personid: miscOnly.value[0].soa_personid,
            soa_program: miscOnly.value[0].soa_program,
            soa_quarter: miscOnly.value[0].soa_quarter,
            soa_section: miscOnly.value[0].soa_section,

            soa_addedby: userID.value,
            soa_custid: null,
            soa_custype: null,
            soa_disc_type: null,
            soa_lab: null,
            soa_lab_price: null,
            soa_lec: null,
            soa_lec_price: null,
            soa_quantity: 0,
            soa_subjcode: null,
            soa_subjid: null,
        };

    });

    filteredItemsMisc.value = fees.value
    await recomputeAccountTotals()
    // preLoading.value = false
    
}


/* ───────────── recalc totals PER account ───────────── */
const recomputeAccountTotals = async () => {
    resetTotals()

    const rows = filteredStudentAccount.value
    if (!rows.length) return

    const payments = await getPaymentDetails(rows[0].soa_acsid, 1)
 
    
    payments.data.forEach(p => {
        totalPayment.value += Number(p.acy_payment || 0)
    })

    scholarshipDetails.value.forEach(e => { 
        if (e.sch_type === 1) totalPercentDiscount.value += e.sch_total
        if (e.sch_type === 2) totalFixedDiscount.value += e.sch_total
    })

    otherChargesDetails.value.forEach(e => { 
        if (e.oth_type === 1) totalPercentOtherCharges.value += e.oth_total
        if (e.oth_type === 2) totalFixedOtherCharges.value += e.oth_total
    })

    // const defaultsubjrate = await getSubjectRate(1)
    // console.log(defaultsubjrate)
    // console.log(filteredStudentAccount.value)
    
    rows.forEach(item => {
        let computedLab = 0;
        if (item.soa_subjid) {

            if(item.subj_extra == 1 || item.subj_extra == 2 || item.subj_extra == 3){
                computedLab = item.subj_lab_units * 1;
            } else {
                computedLab = item.subj_lab_units * 3;
            }

            // console.log(item)

            totalLecCost.value += (item.soa_lec_price || 0) * (item.soa_lec || 0)
            totalLabCost.value += (item.soa_lab_price || 0) * (computedLab || 0)

        } else if (item.soa_custype === 4) {
            const amount = (item.soa_price || 0) * (item.soa_quantity || 0)
            if (item.soa_disc_type === 1) {
                totalPercentDiscount.value += amount / 100
                deductionFromSoa.value += amount / 100
            } else {
                totalFixedDiscount.value += amount
                deductionFromSoa.value += amount
            }
        } else {
            const amount = (item.soa_price || 0) * (item.soa_quantity || 0)
            if (item.soa_custid && !item.soa_itemid) totalCustomItemCost.value += amount
            if (!item.soa_custid && item.soa_itemid) totalMiscCost.value += amount
        }
    })

    // const subtotal =
    //     totalLecCost.value +
    //     totalLabCost.value +
    //     totalMiscCost.value +
    //     totalCustomItemCost.value
 
    // totalTuionFeeNodeduction.value = subtotal
    // totalDiscount.value = subtotal * totalPercentDiscount.value + totalFixedDiscount.value
    // totalCharges.value = totalTuition.value + (totalTuition.value * totalPercentOtherCharges.value) + totalFixedOtherCharges.value
    // totalTuition.value = subtotal - totalDiscount.value
    // grandTotal.value = (totalCharges.value + forwardedBalance.value) - totalPayment.value

    const subtotal = Number(
        (
            totalLecCost.value +
            totalLabCost.value +
            totalMiscCost.value +
            totalCustomItemCost.value
        ).toFixed(2)
    );

    totalTuionFeeNodeduction.value = subtotal;

    totalDiscount.value = Number(
        (
            (subtotal * (totalPercentDiscount.value / 100)) +
            totalFixedDiscount.value
        ).toFixed(2)
    );

    totalTuition.value = Number(
        (subtotal - totalDiscount.value).toFixed(2)
    );

    totalCharges.value = Number(
        (
            totalTuition.value +
            (totalTuition.value * (totalPercentOtherCharges.value / 100)) +
            totalFixedOtherCharges.value
        ).toFixed(2)
    );

    grandTotal.value = Number(
        (totalCharges.value + forwardedBalance.value - totalPayment.value).toFixed(2)
    );

    // console.log(totalTuition.value)
    // console.log(totalCharges.value)
    // console.log(forwardedBalance.value)
    // console.log(totalPayment.value)
    // console.log(grandTotal.value)

    prelimAmount.value =
    midtermAmount.value =
    preFinalAmount.value =
    finalAmount.value = totalTuition.value / 4

    fillTheGaps()
    subtractPayments()
}

const fillTheGaps = () => {
    if (isNaN(totalPayment.value)) totalPayment.value = 0
    if (isNaN(totalLecCost.value)) totalLecCost.value = 0
    if (isNaN(totalLabCost.value)) totalLabCost.value = 0
    if (isNaN(totalMiscCost.value)) totalMiscCost.value = 0
    if (isNaN(totalCustomItemCost.value)) totalCustomItemCost.value = 0
    if (isNaN(totalFixedDiscount.value)) totalFixedDiscount.value = 0
    if (isNaN(totalPercentDiscount.value)) totalPercentDiscount.value = 0
    if (isNaN(totalDiscount.value)) totalDiscount.value = 0
    if (isNaN(grandTotal.value)) grandTotal.value = 0
    if (isNaN(totalTuition.value)) totalTuition.value = 0
    if (isNaN(prelimAmount.value)) prelimAmount.value = 0
    if (isNaN(midtermAmount.value)) midtermAmount.value = 0
    if (isNaN(preFinalAmount.value)) preFinalAmount.value = 0
    if (isNaN(finalAmount.value)) finalAmount.value = 0
}

const subtractPayments = () => {
    let remainingPayment = totalPayment.value

    let prelim_change   = Math.max(prelimAmount.value   - remainingPayment, 0)
    remainingPayment   = Math.max(remainingPayment - prelimAmount.value, 0)

    let midterm_change  = Math.max(midtermAmount.value  - remainingPayment, 0)
    remainingPayment   = Math.max(remainingPayment - midtermAmount.value, 0)

    let prefinal_change = Math.max(preFinalAmount.value - remainingPayment, 0)
    remainingPayment   = Math.max(remainingPayment - preFinalAmount.value, 0)

    let final_change    = Math.max(finalAmount.value    - remainingPayment, 0)

    prelimBalanceAmount.value = prelim_change
    midtermBalanceAmount.value = midterm_change
    preFinalBalanceAmount.value = prefinal_change
    finalBalanceAmount.value = final_change

    preLoading.value = false
    assessing.value = false

    // console.log(grandTotal.value)
}



/* ───────────── helpers ───────────── */
const resetTotals = () => {
    totalPayment.value = 0
    totalLecCost.value = 0
    totalLabCost.value = 0
    totalMiscCost.value = 0
    totalCustomItemCost.value = 0
    totalFixedDiscount.value = 0
    totalPercentDiscount.value = 0
    totalDiscount.value = 0
    grandTotal.value = 0
    totalTuionFeeNodeduction.value = 0
    totalCharges.value = 0
    totalTuition.value = 0
    prelimAmount.value = 0
    midtermAmount.value = 0
    preFinalAmount.value = 0
    finalAmount.value = 0
    deductionFromSoa.value = 0

    // grandTotalMisc.value = 0
    // grandTotalOtherCharges.value = 0
    // grandTotalDeduction.value = 0
    // grandTotalScholarship.value = 0
    // grandTotalScholarshipPercent.value = 0


}

const enrolleeID = ref('')
const settlement = async(mode) => {
    // window.stop()
   assessing.value = true
   preLoading.value = true 

   balanceChecker().then(()=>{
        if(statusChange.value == true || balanceChange.value == true){
            Swal.fire({
                title: "Account Changes Detected",
                text: "This account has been modified by another user or the registrar. Please refresh the page to see the latest updates.",
                icon: "warning",
                confirmButtonText: "Refresh Now"
            }).then(() => {
                resetSOAData()
                loadData()
            });
        }else{
            studentPayment.value = []
            let x = {
                acs_id: selectedAccountHeader.value.soa_acsid,
                per_id: selectedAccountHeader.value.soa_personid,
                enr_id: selectedAccountHeader.value.soa_enrid,
                per_firstname: selectedAccountHeader.value.per_firstname,
                per_middlename: selectedAccountHeader.value.per_middlename,
                per_lastname: selectedAccountHeader.value.per_lastname,
                per_suffixname: selectedAccountHeader.value.per_suffixname,
                acs_balance: grandTotal.value,
                acs_status:filteredStudentSettlement.value.acs_status,
                by_pass: mode,
                ...personDetails.value
            }
            
            studentPayment.value = x
            // console.log(selectedAccountHeader.value)
            // console.log(studentPayment.value)

            showModule.value = 2
            hideButton.value = 1
            assessing.value = false
            preLoading.value = false 
        }
   })
}


const examType = ref('')
const customClass = ref('bg-white')
const tempWaterMark = ref(false)
const permitMap = {
    1: { label: 'Prelims',    balance: prelimBalanceAmount,    className: 'prelim-permit' },
    2: { label: 'Midterms',   balance: midtermBalanceAmount,   className: 'midterm-permit' },
    3: { label: 'Pre-Finals', balance: preFinalBalanceAmount,  className: 'prefinal-permit' },
    4: { label: 'Finals',     balance: finalBalanceAmount,     className: 'final-permit' }
}

const setPermit = (mode) => {
    tempWaterMark.value = false
    const cfg = permitMap[mode]
    if (!cfg) return

    // If balance is 0 → temporary permit
    if (cfg.balance.value === 0) {
        customClass.value = cfg.className
        examType.value = cfg.label
        return
    }

    // If balance > 0 → show Swal for unpaid term
    Swal.fire({
        title: "Notice",
        text: "This Term is not fully paid, are you sure you want to generate a permit?",
        icon: "warning",
        showCancelButton: true,
        confirmButtonColor: "#3085d6",
        cancelButtonColor: "#d33",
        confirmButtonText: "Yes, Generate it!"
    }).then(result => {
        if (result.isConfirmed) {
            examType.value = cfg.label
            customClass.value = 'temporary-permit'
            tempWaterMark.value = true
        }
    })
}




const printPermit = (mode) =>{
    // let name = 'permit'
    let name = studentAccount.value[0].fullname +"-"+ studentAccount.value[0].prog_name +"-"+ "permit"
    // let name = personID.value + '_' + studentSem.value + '_' + studentDateEnr.value.split(" ")[0]
    Swal.fire({
        icon: "success",
        title: "Permit Generated",
        text: "Check your file manager, refreshing the page",
         confirmButtonText: "Ok, Got it!"
    }).then(async(result) => {
        if (result.isConfirmed) {
            Swal.fire({
                title: "Generating PDF...",
                text: "Please wait while we prepare your receipt.",
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });

            // await pdfGenerator(name, 'a6', 'portrait', 0)
            // setTimeout(() => {
            //         Swal.close();
            //         // location.reload();
            //     }, 1000);
            let name = "permit";
            let receiptWidth = 4.13; // in inches, your receipt width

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
                return;
            }

            setTimeout(() => {
                Swal.close();
                // location.reload();
            }, 1000);
        }

    });
}

const grandTotalSubj = computed(() => {
    return Object.values(subjectsOnly.value).reduce((total, c) => {
        return total +
            (((c.soa_lec_price || 0) * (c.soa_lec || 0)) +
            (getTotalLab(c.soa_lab, c.soa_lab_price ,c.subj_extra)));
    }, 0);
});

const grandTotalMisc = computed(() => {
    return Object.values(miscOnly.value)
        .filter(c => !c.soa_custid)
        .reduce((total, c) => {
            return total + ((Number(c.soa_price) || 0) * (Number(c.soa_quantity) || 0));
        }, 0);
});

const grandTotalOtherCharges = computed(() => {
    return Object.values(otherChargesDetails.value).reduce((total, o) => {
        return total + (Number(o.oth_total) || 0);
    }, 0);
});

const grandTotalDeduction = computed(() => {
    return Object.values(deductionOnly.value).reduce((total, d) => {
        return total + ((Number(d.soa_price) || 0) * (Number(d.soa_quantity) || 0));
    }, 0);
});

const grandTotalScholarship = computed(() => {
    return scholarshipDetails.value.reduce((total, s) => {
        if (s.sch_type == 2) {
            return total + (Number(s.sch_total) || 0);
        }
        return total;
    }, 0);
});

const grandTotalScholarshipPercent = computed(() => {
    return scholarshipDetails.value.reduce((total, s) => {
        if (s.sch_type == 1) {
            return total + ((Number(s.sch_value) || 0) / 100);
        }
        return total;
    }, 0);
});

const savingUpdate = ref(false)
const showAddItems = ref(false)
const showAddOthers = ref(false)

const updateStatement = (data, mode, type) => {
    let x = {};
    // let y = {};

    switch(type){
        case 'misc':
            showAddItems.value = !showAddItems.value
            filteredItemsMisc.value = miscOnly.value
            filteredMisc.value = miscOnly.value
            searchItem.value = ''
            return;
            // break;

        case 'misc-add':
            if(mode == 1 || mode == 2){
                if (data.soa_quantity <= 0 || data.soa_quantity > 99) {
                    Swal.fire({
                        icon: "warning",
                        title: "Invalid Quantity",
                        text: "Quantity must be between 1 and 99.",
                    });
                    return;
                }
                if (data.soa_price <= 0 || data.soa_price > 999999) {

                    Swal.fire({
                        icon: "warning",
                        title: "Invalid Line Total",
                        text: "Line total must be between ₱1.00 and ₱999,999.00.",
                    });
                    return;
                }

                if(mode == 2){ // sa add lang mag check if duplicate
                    let y = miscOnly.value.find((e) => {
                        return e.soa_itemid == data.soa_itemid;
                    });

                    if (y) {
                        Swal.fire({
                            icon: "info",
                            title: "Duplicate Item",
                            text: "Can't add this item because it is already added on the charges.",
                        });
                        return;
                    }
                }
            }
            break;
        case 'others-add':

            if(mode == 2){ // 1 is update
                if (!othersType.value) {
                    Swal.fire({
                        icon: "warning",
                        title: "Please Select Type",
                        text: "Fixed or Exact Amount",
                    });
                    return;
                }
                if (othersDesc.value <= 0 || othersDesc.value > 999999) {

                    Swal.fire({
                        icon: "warning",
                        title: "Empty Description",
                        text: "A valid and comprehensible decription is required",
                    });
                    return;
                }

                if (othersValue.value <= 0 || othersValue.value > 999999) {

                    Swal.fire({
                        icon: "warning",
                        title: "Invalid Line Total",
                        text: "Must be a valid nmeric value",
                    });
                    return;
                }
                data = {
                    oth_description: othersDesc.value,
                    oth_type: othersType.value,
                    oth_value: othersValue.value,
                    oth_acsid: miscOnly.value[0].soa_acsid,
                    oth_enrid: subjectsOnly.value[0].soa_enrid,
                    oth_personid: miscOnly.value[0].soa_personid
                }
            }
            break;

        case 'deduc-add':
            if(mode == 2){
                if (!deducDesc.value) {

                    Swal.fire({
                        icon: "warning",
                        title: "Empty Description",
                        text: "A valid and comprehensible decription is required",
                    });
                    return;
                }

                if (deducValue.value <= 0 || deducValue.value > 999999) {

                    Swal.fire({
                        icon: "warning",
                        title: "Invalid Line Total",
                        text: "Must be a valid nmeric value",
                    });
                    return;
                }

                // if add dun lang need
                    data = { //kaya subjects only kasi matic na meron yan data kahit isa lang
                        soa_desc: deducDesc.value,
                        soa_price: deducValue.value,
                        soa_acsid: subjectsOnly.value[0].soa_acsid,
                        soa_actid: subjectsOnly.value[0].soa_actid,
                        soa_course: subjectsOnly.value[0].soa_course,
                        soa_curriculum: subjectsOnly.value[0].soa_curriculum,
                        soa_dateenrolled: subjectsOnly.value[0].soa_dateenrolled,
                        soa_enrid: subjectsOnly.value[0].soa_enrid,
                        soa_enrolledby: subjectsOnly.value[0].soa_enrolledby,
                        soa_gradelvl: subjectsOnly.value[0].soa_gradelvl,
                        soa_headerid: subjectsOnly.value[0].soa_headerid,
                        soa_personid: subjectsOnly.value[0].soa_personid,
                        soa_program: subjectsOnly.value[0].soa_program,
                        soa_quarter: subjectsOnly.value[0].soa_quarter,
                        soa_section: subjectsOnly.value[0].soa_section,
                }
            }
                
            break;

            case 'scho-add':

            if(mode == 2){ // 1 is update 2 add new
                if (!schoType.value) {
                    Swal.fire({
                        icon: "warning",
                        title: "Please Select Type",
                        text: "Fixed or Exact Amount",
                    });
                    return;
                }
                if (!schoDesc.value) {

                    Swal.fire({
                        icon: "warning",
                        title: "Empty Description",
                        text: "A valid and comprehensible decription is required",
                    });
                    return;
                }

                if (schoValue.value <= 0 || schoValue.value > 999999) {

                    Swal.fire({
                        icon: "warning",
                        title: "Invalid Line Total",
                        text: "Must be a valid nmeric value",
                    });
                    return;
                }
                data = {
                    sch_description: schoDesc.value,
                    sch_type: schoType.value,
                    sch_value: schoValue.value,
                    sch_acsid: subjectsOnly.value[0].soa_acsid,
                    sch_enrid: subjectsOnly.value[0].soa_enrid,
                    sch_personid: subjectsOnly.value[0].soa_personid
                }
            }
            break;
       
        
    }

    
    x = {
        ...data,
        soa_user:userID.value,
        mode:mode,
        type:type
    };

    saveAssess(x)
};

const saveAssess = (data) =>{
    Swal.fire({
        title: 'Save Changes?',
        text: 'Are you sure you want to update this record? this action is irreversible',
        icon: "warning",
        showCancelButton: true,
        confirmButtonColor: "#3085d6",
        cancelButtonColor: "#d33",
        confirmButtonText: "Yes, proceed!",
    }).then(async (result) => {
        if (result.isConfirmed) {
            Swal.fire({
                title: "Saving Updates",
                text: "Please wait while we check all necessary details.",
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });
            studentAssessment(data).then((res)=>{
                if (res.status == 200) {
                    Swal.fire({
                        title: "Update Successful",
                        text: "Changes applied, refreshing the page",
                        icon: "success"
                    }).then(()=>{
                        Swal.close();
                        savingUpdate.value = false
                    });

                    assessSOA()

                } else {
                    Swal.fire({
                        title: "Update Failed",
                        text: "Unknown error occured, try again later",
                        icon: "error"
                    }).then(()=>{
                        Swal.close();
                        savingUpdate.value = false
                        
                    });
                }
                
                resetSOAData()
                loadData()

            })
        }
    })
}

const tabMode = ref(0)
const searchItem = ref('')
const filteredItemsMisc = ref([])
const filteredMisc = ref([])
const filteredOthers = ref([])

const othersDesc = ref('')
const othersType = ref(1)
const othersValue = ref(0)

const deducDesc = ref('')
// const deducType = ref(4)
const deducValue = ref(0)

const schoDesc = ref('')
const schoType = ref('')
const schoValue = ref(0)

const filterItems = () =>{

    switch(tabMode.value){

        //subjects
        case 1:
        break;

        //misc
        case 2:
            if(showAddItems.value){
                filteredItemsMisc.value = fees.value.filter((e)=>{
                    if(e.soa_desc.toUpperCase().includes(searchItem.value.toUpperCase())){
                        return{
                            ...e
                        }
                    }
                })
            }else{
                filteredMisc.value = miscOnly.value.filter((e)=>{
                    if(e.soa_desc.toUpperCase().includes(searchItem.value.toUpperCase())){
                        return{
                            ...e
                        }
                    }
                })
            }
        break;

        //others
        case 3:
            filteredOthers.value = otherChargesDetails.value.filter((e)=>{
                if(e.oth_description.toUpperCase().includes(searchItem.value.toUpperCase())){
                    return{
                        ...e
                    }
                }
            })
        break;
        
        //deductions
        case 4:
        break;
        
        //scholarship
        case 5:
        break;
    }
    
}

const assessSOA = async () =>{
    
    Swal.fire({
        title: "Assessment Confirmation",
        text: "Are you sure you want to assess this account?",
        icon: "warning",
        confirmButtonText: "Assess Now",
        showCancelButton: true,
        confirmButtonColor: "#3085d6",
        cancelButtonColor: "#d33",
    }).then(async (result) => {
        if (result.isConfirmed) {
            assessing.value = true
            preLoading.value = true
            balanceChecker().then(()=>{
                if(statusChange.value == true || balanceChange.value == true){
                    Swal.fire({
                        title: "Account Changes Detected",
                        text: "This account has been modified by another user or the registrar. Please refresh the page to see the latest updates.",
                        icon: "warning",
                        confirmButtonText: "Refresh Now"
                    }).then(() => {
                        resetSOAData()
                        loadData()
                    });
                }else{
                    loadData().then(()=>{
                        var rounded_bill = Math.round(grandTotal.value * 100) / 100;
                        var data = {
                            final_bill :  rounded_bill,
                            forwarded_balance :  forwardedBalance.value? forwardedBalance.value:0,
                            acs_id: selectedAcsId.value,
                            acs_enrid: enrolleeID.value,
                            user: userID.value
                        }
                        // console.log(data)
                        // console.log(grandTotal.value)

                        studentAssessmentSOA(data).then((res)=>{
                            if(res.status == 200){
                                    Swal.fire({
                                        title: "Assessment Successful",
                                        text: "Account has been assessed successfully.",
                                        icon: "success"
                                    }).then(()=>{
                                        assessing.value = false
                                        preLoading.value = false
                                        resetSOAData()
                                        loadData()
                                    });
                            }else{
                                Swal.fire({
                                    title: "Assessment Failed",
                                    text: "Unknown error occured, try again later",
                                    icon: "error"
                                }).then(()=>{
                                    location.reload()
                                    // assessing.value = false
                                    // preLoading.value = true
                                    // resetSOAData()
                                    // loadData()
                                });
                            }
                        })
                    })
                }
            });
        }else{
            assessing.value = false
            preLoading.value = false
        }  
    })
}

const getTotalLab = (lab, price, unit) => {
    let total_lab = 0;

    if (unit == 1 || unit == 2 || unit == 3) {
        total_lab = Number(lab) || 0;
    } else {
        total_lab = (Number(lab) || 0) * 3;
    }

    return total_lab * (Number(price) || 0);
};


const loadingKeepItems = ref(false)
const showModule = ref(1)
const hideButton = ref(0)
const showKeeps = (mode) =>{
  
    // if(mode == 1){ // means changes saved needs to fetch these again
    //     preLoading.value = true
    //     resetSOAData()
    //     loadData()
    // }

    showModule.value = 3
    hideButton.value = 1

}

const antiBrute = () =>{
    window.stop()
}

const getAccountStatus = (status) => {
    const statuses = {
        0: 'Dropped / Official',
        1: 'Active',
        2: 'Completed',
        3: 'Dropped / Unofficial'
    }

    return statuses[status] ?? 'Unknown'
}

const getAccountStatusClass = (status) => {
    const statuses = {
        0: 'fw-bold text-end text-danger',
        1: 'fw-bold text-end text-primary',
        2: 'fw-bold text-end text-success',
        3: 'fw-bold text-end text-warning'
    }

    return statuses[status] ?? 'Unknown'
}

const refreshState = async() =>{
    preLoading.value = true
    resetSOAData()

    let brgyid = personDetails.value.per_curr_barangay
    getDemograph(1, brgyid).then(async(res)=>{ // load the address first to maintain time 1 means fetch a barangay
        demograph.value = res
        await loadData()
    })
}

const showSOA = ref(false)
const generateSOA = () =>{
    showModule.value = 4
    hideButton.value = 1
}

</script>

<template>
    <div class="p-2 h-100 small-font">
        <!-- LOADER -->
        <div v-if="preLoading" class="p-2 h-100 d-flex justify-content-center align-items-center">
            <NeuLoader2 />
        </div>

        <div class="w-100 d-flex flex-column text-dim" v-else>
            
            <div class="w-100 neu-card p-4 text-start">

                <h4 class="fw-bold mb-2">Student Ledger</h4>
                <hr/>
                <div class="mt-2">
                    <div class="row w-100">
                        <div class="col-lg-3 col-md-12 d-flex flex-column justify-content-center">
                            <span class="fw-bold">Accounts</span>
                            <select class="neu-input neu-select mt-2" v-model="selectedAcsId" @change="loadAccount()" :disabled="showPaymentModal? true:false">
                                <option disabled value="">Select Account Set</option>

                                <option v-for="group in studentAccounts" :key="group.soa_acsid" :value="group.soa_acsid">
                                    Account Set #{{ group.soa_acsid }}
                                    <!-- ({{ group.items[0].soa_enrid }} items) -->
                                </option>
                            </select>
                        </div>
                        <div class="col-lg-9 col-md-12">
                            <div class="account-note">
                                <i class="fas fa-info-circle"></i>
                                <div class="row">
                                    <div v-if="soaStatus == 3" class="col-lg-6 col-md-12">
                                        <strong class="text-danger">Outstanding Balance</strong>
                                        <p>
                                            This student leave without notice during the academic term, and this account still has an outstanding balance.
                                            Please either settle the remaining balance or forward the outstanding amount
                                            to the student's latest account before proceeding.
                                        </p>
                                    </div>
                                    <div v-if="soaStatus == 0 " class="col-lg-6 col-md-12">
                                        <strong class="text-warning">Outstanding Balance / Dropped</strong>
                                        <p>
                                            This student was officially dropped during the academic term, and this account still has an outstanding balance.
                                            Please either settle the remaining balance or forward the outstanding amount
                                            to the student's latest account before proceeding.
                                        </p>
                                    </div>

                                    <div v-else-if="soaStatus == 2" class="col-lg-6 col-md-12">
                                        <strong class="text-success">Account Fully Settled</strong>
                                        <p>
                                            This account has been fully paid and settled. The student successfully completed the academic term,
                                            and no outstanding balance remains for this account.
                                        </p>
                                    </div>

                                    <div v-else class="col-lg-6 col-md-12">
                                        <strong class="text-primary">Active Account</strong>
                                        <p>
                                            Select an account from the list to view its Statement of Account, payment history, and current balance.
                                            The student's most recent account is automatically selected and displayed by default.
                                        </p>
                                    </div>
                                    <div class="col-lg-6 col-md-12 " v-if="!assessing">
                                        <div class="h-100 d-flex justify-content-end align-items-center">
                                            <div class="d-flex justify-content-end gap-2 w-75">
                                                <!-- Add Payment button only in mode 2 -->
                                                <button v-if="modeID === 1 && showModule == 1 && hideButton == 0" type="button" @click="settlement(true)"
                                                    class="neu-btn neu-blue w-100 p-2">
                                                    <font-awesome-icon icon="fa-solid fa-cash-register"/> By-Pass Payment
                                                </button>
                                                <button v-if="modeID === 1 && showModule == 1 && hideButton == 0" type="button" @click="showKeeps(0)"
                                                    class="neu-btn neu-green w-100 p-2">
                                                    <font-awesome-icon icon="fa-solid fa-money-bill"/> View Accounts
                                                </button>
                                                <div v-if="modeID === 2 && assessedStatus == true && showModule == 1 && hideButton == 0">
                                                    <p class="dfw-bold">Date Assessed:
                                                        <span class="text-dark fw-normal">
                                                            {{ formatDateTime(dateAssessed) }}
                                                        </span>
                                                    </p>
                                                    <p class="dfw-bold">Assessed By: 
                                                        <span class="text-dark fw-normal">
                                                            {{ assessedBy }}
                                                        </span>
                                                    </p>
                                                    <button type="button" @click="settlement(false)"
                                                        class="neu-btn neu-blue p-2 mt-2">
                                                        <font-awesome-icon icon="fa-solid fa-cash-register"/> Add Payment
                                                    </button>
                                                </div>
                                                <div v-if="modeID === 2 && assessedStatus == false && showModule == 1 && hideButton == 0"
                                                    class="p-2 d-flex flex-column justify-content-center align-items-center w-100">
                                                    <p class="text-danger fw-bold">Notice: 
                                                        <span class="text-dark fw-normal">
                                                            This Account is not yet assessed, please assess the account first before adding a payment.
                                                        </span>
                                                    </p>
                                                    <button type="button" @click="refreshState()"
                                                        class="neu-btn neu-orange p-2 mt-2">
                                                        <font-awesome-icon icon="fa-solid fa-rotate-left"/> Check Status
                                                    </button>
                                                </div>
                                               
                                                <button v-if="hideButton == 1" class="neu-btn neu-orange p-2 w-50" @click="showModule = 1, hideButton = 0, antiBrute()">
                                                    <font-awesome-icon icon="fa-solid fa-rotate-left"/> Return to Statement
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="mt-3 mb-3 w-100 neu-card p-4 text-start">

                <h6 class="mb-2 small-text">Account Assessment / Breakdown</h6>
                <hr/>
                <div class="mt-2">
                    <div class="row w-100">
                        <div class="col-lg-3 col-md-12 mb-md-3" >
                            <div class="p-3 h-100" v-if="!assessing">

                                <!-- PROFILE IMAGE -->
                                <div class="text-center mb-3">
                                    <div class="profile-wrapper mx-auto">
                                        <img 
                                            onerror="this.onerror=null; this.src='/img/profile_default.png';"
                                            :src="selectedAccountHeader.per_profile 
                                                ? 'http://sims.clcst.edu.local:8000/storage/profiles/' + selectedAccountHeader.per_profile 
                                                : '/img/profile_default.png'"
                                            class="profile-image"
                                        />
                                    </div>
                                </div>


                                <!-- NAME -->
                                <div class="text-center mb-4">
                                    <p class="fw-bold mb-1">
                                        {{
                                            `${selectedAccountHeader.per_firstname || ''} 
                                            ${selectedAccountHeader.per_middlename || ''} 
                                            ${selectedAccountHeader.per_lastname || ''} 
                                            ${selectedAccountHeader.per_suffixname || ''}`
                                            .trim()
                                        }}
                                    </p>

                                    <span class="badge rounded-pill px-3 py-2">
                                        {{ selectedAccountHeader.student_id || 'NO STUDENT ID' }}
                                    </span>
                                </div>


                                <!-- INFORMATION -->
                                <div class="student-info">

                                    <div class="info-item">
                                        <font-awesome-icon icon="fa-solid fa-envelope"></font-awesome-icon>
                                        <div>
                                            <small>Email</small>
                                            <strong>{{ selectedAccountHeader.per_email || 'N/A' }}</strong>
                                        </div>
                                    </div>


                                    <div class="info-item">
                                        <font-awesome-icon icon="fa-solid fa-calendar"></font-awesome-icon>
                                        <div>
                                            <small>Semester Enrolled</small>
                                            <strong>{{ selectedAccountHeader.quarter_desc || '-' }}</strong>
                                        </div>
                                    </div>


                                    <div class="info-item">
                                        <font-awesome-icon icon="fa-solid fa-graduation-cap"></font-awesome-icon>
                                        <div>
                                            <small>Course</small>
                                            <strong>{{ selectedAccountHeader.prog_name || 'N/A' }}</strong>
                                        </div>
                                    </div>


                                    <div class="info-item">
                                        <font-awesome-icon icon="fa-solid fa-layer-group"></font-awesome-icon>
                                        <div>
                                            <small>Grade Level</small>
                                            <strong>{{ selectedAccountHeader.gradelvl_desc || 'N/A' }}</strong>
                                        </div>
                                    </div>


                                    <div class="info-item">
                                        <font-awesome-icon icon="fa-solid fa-user"></font-awesome-icon>
                                        <div>
                                            <small>Section</small>
                                            <strong>{{ selectedAccountHeader.section_name || 'N/A' }}</strong>
                                        </div>
                                    </div>


                                    <div class="info-item">
                                        <font-awesome-icon icon="fa-solid fa-clock"></font-awesome-icon>
                                        <div>
                                            <small>Date Enrolled</small>
                                            <strong>
                                                {{
                                                    selectedAccountHeader.soa_dateenrolled 
                                                    ? formatDateTime(selectedAccountHeader.soa_dateenrolled) 
                                                    : 'N/A'
                                                }}
                                            </strong>
                                        </div>
                                    </div>


                                    <div class="mt-3" v-if="!assessing || !preLoading">

                                        <button class="neu-btn neu-blue p-2" @click="generateSOA()">
                                            <font-awesome-icon icon="fa-solid fa-folder"/> Generate SOA
                                        </button>

                                        <button class="neu-btn neu-green p-2 mt-2" @click="assessSOA()" v-if="modeID === 1 && assessed != 1">
                                            <font-awesome-icon icon="fa-solid fa-wrench"/>Assess Student 
                                        </button>
                                        <p class="fw-bold" v-if="assessing && modeID === 1">Assesing...</p>
                                    </div>


                                </div>

                            </div>
                            <div class="d-flex justify-content-center p-3 h-100" v-else>
                                <p class="fw-bold">Loading Please Wait...</p>
                            </div>
                        </div>
                        <div class="col-lg-9 col-md-12"  v-if="showModule == 1">
                            <div class="d-flex flex-column w-100 p-3 neu-card-inner" v-if="!assessing">
                                <div>
                                    <ul class="nav nav-tabs" id="myTab" role="tablist">
                                        <li class="nav-item" role="presentation" @click="tabMode = 0">
                                            <button class="nav-link text-dark active" id="sum-tab" data-bs-toggle="tab" data-bs-target="#sum" type="button" role="tab" aria-controls="sum" aria-selected="true">Total Summary</button>
                                        </li>
                                        <li class="nav-item" role="presentation" @click="tabMode = 1">
                                            <button class="nav-link text-dark" id="subjects-tab" data-bs-toggle="tab" data-bs-target="#subjects" type="button" role="tab" aria-controls="subjects" aria-selected="false">Subjects</button>
                                        </li>
                                        <li class="nav-item" role="presentation" @click="tabMode = 2">
                                            <button class="nav-link text-dark" id="misc-tab" data-bs-toggle="tab" data-bs-target="#misc" type="button" role="tab" aria-controls="misc" aria-selected="false">Miscellaneous</button>
                                        </li>
                                        <li class="nav-item" role="presentation" @click="tabMode = 3">
                                            <button class="nav-link text-dark" id="others-tab" data-bs-toggle="tab" data-bs-target="#others" type="button" role="tab" aria-controls="others" aria-selected="false">Other Charges</button>
                                        </li>
                                        <li class="nav-item" role="presentation" @click="tabMode = 4">
                                            <button class="nav-link text-dark" id="deduc-tab" data-bs-toggle="tab" data-bs-target="#deduc" type="button" role="tab" aria-controls="deduc" aria-selected="false">Deductions</button>
                                        </li>
                                        <li class="nav-item" role="presentation" @click="tabMode = 5">
                                            <button class="nav-link text-dark" id="scho-tab" data-bs-toggle="tab" data-bs-target="#scho" type="button" role="tab" aria-controls="scho" aria-selected="false">Scholarships</button>
                                        </li>
                                        <li class="nav-item" role="presentation" @click="tabMode = 0">
                                            <button class="nav-link text-dark" id="permit-tab" data-bs-toggle="tab" data-bs-target="#permit" type="button" role="tab" aria-controls="permit" aria-selected="false">Permit / Terms</button>
                                        </li>
                                        <li class="nav-item" role="presentation" @click="tabMode = 0">
                                            <button class="nav-link text-dark" id="pay-tab" data-bs-toggle="tab" data-bs-target="#pay" type="button" role="tab" aria-controls="pay" aria-selected="false">Payment History</button>
                                        </li>
                                    </ul>
                                    <div class="tab-content" id="myTabContent">
                                        <div class="tab-pane fade" id="subjects" role="tabpanel" aria-labelledby="subjects-tab">
                                            <div class="overflow-auto"  style="height: 700px;">
                                                <table class="soa-summary-table">
                                                    <thead class="table-light">
                                                        <tr>
                                                            <th>Description</th>
                                                            <th class="text-end">Lec</th>
                                                            <th class="text-end">Lab</th>
                                                            <th class="text-end">Units</th>
                                                            <th class="text-end text-muted">Lec Rate</th>
                                                            <th class="text-end text-muted">Lab Rate</th>
                                                            <th class="text-end fw-bold">Amount (₱)</th>
                                                            <!-- <th class="text-end fw-bold">Action</th> -->
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        <tr v-if="!Object.keys(subjectsOnly).length && !preLoading">
                                                            <td colspan="8" class="text-center text-danger fw-bold py-4">
                                                                No Billing Items Found
                                                            </td>
                                                        </tr>

                                                        <tr v-if="Object.keys(subjectsOnly).length && !preLoading"
                                                            v-for="(c, index) in subjectsOnly" :key="index">

                                                            <td class="text-start">
                                                                <span class="fst-italic">{{ c.soa_desc }}</span>
                                                                <span class="fw-bold"> ({{ c.subj_code
                                                                }})</span>
                                                            </td>

                                                            <td class="text-end">{{ c.soa_lec || '-' }}</td>
                                                            <td class="text-end">{{ c.soa_lab || '-' }}</td>

                                                            <td class="text-end">
                                                                <span>
                                                                    {{ (c.soa_lec || 0) + (c.soa_lab || 0) }}
                                                                </span>
                                                            </td>

                                                            <td class="text-end text-muted">{{ c.soa_lec_price || 0 }}</td>
                                                            <td class="text-end text-muted">{{ c.soa_lab_price || 0 }}</td>
                                                            <td class="text-end">
                                                                <span class="fw-bold">
                                                                    {{ pesoConverter((c.soa_lec * c.soa_lec_price || 0) + ( getTotalLab(c.soa_lab, c.soa_lab_price, 
                                                                    c.subj_extra) || 0)) }}
                                                                </span>
                                                            </td>
                                                            <!-- <td class="text-end fw-bold">
                                                                <button class="neu-btn neu-red" @click="updateStatement(c, 2)" v-if="!savingUpdate">
                                                                    <font-awesome-icon icon="fa-solid fa-trash"  />
                                                                </button>
                                                                <p v-else>Saving...</p>
                                                            </td> -->
                                                        </tr>
                                                        <tr>
                                                            <td class="fw-bold">Grand Total</td>
                                                            <td class="text-end fw-bold text-success" colspan="7">{{ pesoConverter(grandTotalSubj) }}</td>
                                                        </tr>
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>
                                        <div class="tab-pane fade" id="misc" role="tabpanel" aria-labelledby="misc-tab">
                                            <div class="overflow-auto" style="height: 700px;">
                                                <table class="soa-summary-table">
                                                    <thead class="table-light">
                                                        <tr>
                                                            <th colspan="1">Add Item</th>
                                                            <th colspan="4">
                                                                <div class="d-flex gap-2 w-100 align-items-center justify-content-end">
                                                                    <input class="neu-input" v-model="searchItem" @keyup="filterItems()" placeholder="Type here to search..."/>
                                                                    <button class="neu-btn neu-blue p-2" @click="updateStatement(c, 1, 'misc')" v-if="!savingUpdate" style="width:150px;">
                                                                        <span v-if="!showAddItems"><font-awesome-icon  icon="fa-solid fa-plus"/> Add</span>
                                                                        <span v-else><font-awesome-icon icon="fa-solid fa-rotate-left"/> Return</span>
                                                                    </button>
                                                                </div>
                                                            </th>
                                                        </tr>
                                                        <tr>
                                                            <th>Description</th>
                                                            <th style="width:150px" class="text-center">Qty</th>
                                                            <th style="width:150px" class="text-center">Line Total</th>
                                                            <th class="text-center fw-bold">Amount (₱)</th>
                                                            <th class="text-center fw-bold text-start">Action</th>
                                                        </tr>
                                                    </thead>

                                                    <tbody v-if="!showAddItems">
                                                        <tr v-if="!Object.keys(filteredMisc).length && !preLoading">
                                                            <td colspan="10" class="text-center text-danger fw-bold py-4">
                                                                No Billing Items Found
                                                            </td>
                                                        </tr>

                                                        <tr v-if="Object.keys(filteredMisc).length && !preLoading"
                                                            v-for="(c, index) in filteredMisc" :key="index">

                                                            <td class="text-start">
                                                                <span class="fst-italic">{{ c.soa_desc }}</span>
                                                            </td>

                                                            <td class="text-center">
                                                                <input class="neu-input w-100" type="number" v-model.number="c.soa_quantity"/>
                                                            </td>

                                                            <td class="text-center">
                                                                <input class="neu-input w-100" type="number" v-model.number="c.soa_price"/>
                                                            </td>

                                                            <td class="text-center fw-bold">
                                                                <span>
                                                                    {{ pesoConverter(c.soa_price * c.soa_quantity) }}
                                                                </span>
                                                            </td>
                                                            <td class="text-center fw-bold">
                                                                <div class="d-flex gap-1 w-100" v-if="!savingUpdate">
                                                                    <button class="neu-btn neu-red w-100" @click="updateStatement(c, 3, 'misc-add')">
                                                                        <font-awesome-icon icon="fa-solid fa-trash"  />
                                                                    </button>
                                                                    <!-- <button class="neu-btn neu-green w-100" @click="updateStatement(c, 1, 'misc-add')">
                                                                        <font-awesome-icon icon="fa-solid fa-save"  />
                                                                    </button> -->
                                                                </div>
                                                                <p v-else>Saving...</p>
                                                            </td>
                                                        </tr>
                                                        <tr>
                                                            <td class="fw-bold">Grand Total</td>
                                                            <td class="text-end fw-bold text-success" colspan="4">{{ pesoConverter(grandTotalMisc) }}</td>
                                                        </tr>
                                                    </tbody>
                                                    <tbody v-if="showAddItems">
                                                        <tr v-if="!Object.keys(filteredItemsMisc).length && !preLoading">
                                                            <td colspan="10" class="text-center text-danger fw-bold py-4">
                                                                No Billing Items Found
                                                            </td>
                                                        </tr>

                                                        <tr v-if="Object.keys(filteredItemsMisc).length && !preLoading"
                                                            v-for="(c, index) in filteredItemsMisc" :key="index">

                                                            <td class="text-start">
                                                                <span class="fst-italic">{{ c.soa_desc }}</span>
                                                            </td>

                                                            <td class="text-center">
                                                                <input class="neu-input w-100" type="number" v-model.number="c.soa_quantity"/>
                                                            </td>

                                                            <td class="text-center">
                                                                <input class="neu-input w-100" type="number" v-model.number="c.soa_price"/>
                                                            </td>

                                                            <td class="text-center fw-bold">
                                                                <span>
                                                                    {{ pesoConverter(c.soa_price * c.soa_quantity) }}
                                                                </span>
                                                            </td>
                                                            <td class="text-center fw-bold">
                                                                <div class="d-flex gap-1 w-100" v-if="!savingUpdate" width="120px">
                                                                    <button class="neu-btn neu-green w-100" @click="updateStatement(c, 2, 'misc-add')">
                                                                        <font-awesome-icon icon="fa-solid fa-add"  />
                                                                    </button>
                                                                </div>
                                                                <p v-else>Saving...</p>
                                                            </td>
                                                        </tr>
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>
                                        <div class="tab-pane fade" id="others" role="tabpanel" aria-labelledby="others-tab">
                                            <div class="overflow-auto" style="height: 700px;">
                                                <table class="soa-summary-table">
                                                    <thead class="table-light">
                                                        
                                                        <tr class="bg-secondary-subtle">
                                                            <th>Add Charge</th>
                                                            <th width="300px">
                                                                <input class="neu-input w-100" type="text" v-model="othersDesc"/>
                                                            </th>
                                                            <th width="300px">
                                                                <div class="d-flex flex-column gap-2">
                                                                    <!-- <select class="neu-input neu-select" v-model="othersType">
                                                                        <option disabled value="">Select Type</option>
                                                                        <option value="1">Fixed Amount</option>
                                                                        <option value="2">Percentage</option>
                                                                    </select> -->
                                                                    <input class="neu-input w-100" type="number" v-model="othersValue"/>
                                                                </div>
                                                                
                                                            </th>
                                                            <th>
                                                                <div class="d-flex gap-2 w-100 align-items-center justify-content-end">
                                                                    <button class="neu-btn neu-blue p-2" @click="updateStatement(null, 2, 'others-add')" v-if="!savingUpdate" style="width:150px;">
                                                                        <span><font-awesome-icon  icon="fa-solid fa-plus"/> Add</span>
                                                                    </button>
                                                                </div>
                                                            </th>
                                                        </tr>
                                                        <tr>
                                                            <th colspan="1">Search Charge</th>
                                                            <th colspan="3">
                                                                <div class="d-flex gap-2 w-100 align-items-center justify-content-end">
                                                                    <input class="neu-input" v-model="searchItem" @keyup="filterItems()" placeholder="Type here to search..."/>
                                                                </div>
                                                            </th>
                                                        </tr>
                                                        <tr>
                                                            <th>Description</th>
                                                            <th class="text-center fw-bold">Type / Amount (₱)</th>
                                                            <th class="text-center">Date Added / Added By</th>
                                                            <th class="text-center">Actions</th>
                                                        </tr>
                                                    </thead>

                                                    <tbody>
                                                        <tr v-if="!Object.keys(filteredOthers).length && !preLoading">
                                                            <td colspan="10" class="text-center text-danger fw-bold py-4">
                                                                No Billing Items Found
                                                            </td>
                                                        </tr>

                                                        <tr v-if="Object.keys(filteredOthers).length && !preLoading"
                                                            v-for="(o, index) in filteredOthers" :key="index">

                                                            <td class="text-start">
                                                                <!-- <span class="fst-italic">{{ o.oth_description }}</span> -->
                                                                <input class="neu-input w-100" type="text" v-model="o.oth_description"/>
                                                            </td>
                                                            <td class="text-end">
                                                                <!-- <span>
                                                                    {{ o.oth_type == 1 ? 'Fixed Amount' : 'Percentage' }}
                                                                </span> -->
                                                                 <!-- {{ pesoConverter(o.oth_total) }} -->
                                                                <div class="d-flex flex-column gap-2">
                                                                    <!-- <select class="neu-input neu-select" v-model="o.oth_type">
                                                                        <option disabled value="">Select Type</option>
                                                                        <option value="1">Fixed Amount</option>
                                                                        <option value="2">Percentage</option>
                                                                    </select> -->
                                                                    <input class="neu-input w-100" type="number" v-model.number="o.oth_value"/>
                                                                </div>
                                                            </td>
                                                            <td class="text-end fw-bold">
                                                                <span>
                                                                    {{ o.addedby_name }}
                                                                </span><br/>
                                                                <span>
                                                                    {{ formatDateTime(o.oth_dateadded) }}
                                                                </span>
                                                            </td>
                                                            <td class="text-center fw-bold">
                                                                <div class="d-flex gap-1 w-100" v-if="!savingUpdate">
                                                                    <button class="neu-btn neu-red w-100" @click="updateStatement(o, 3, 'others-add')">
                                                                        <font-awesome-icon icon="fa-solid fa-trash"  />
                                                                    </button>
                                                                    <!-- <button class="neu-btn neu-green w-100" @click="updateStatement(o, 1, 'others-add')">
                                                                        <font-awesome-icon icon="fa-solid fa-save"  />
                                                                    </button> -->
                                                                </div>
                                                                <p v-else>Saving...</p>
                                                            </td>
                                                        </tr>
                                                        <tr>
                                                            <td class="fw-bold">Grand Total</td>
                                                            <td class="text-end fw-bold text-success" colspan="4">{{ pesoConverter(grandTotalOtherCharges) }}</td>
                                                        </tr>
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>
                                        <div class="tab-pane fade" id="deduc" role="tabpanel" aria-labelledby="deduc-tab">
                                            <div class="overflow-auto" style="height: 700px;">
                                                <table class="soa-summary-table">
                                                    <thead class="table-light">
                                                        <tr>
                                                            <th colspan="1">Add Deduction</th>
                                                            <th colspan="4">
                                                                <div class="d-flex gap-2 w-100 align-items-center justify-content-end">
                                                                    <input class="neu-input w-100" type="text" v-model="deducDesc"/>
                                                                    <input class="neu-input w-100" type="number" v-model.number="deducValue"/>
                                                                    <button class="neu-btn neu-blue p-2" @click="updateStatement(null, 2, 'deduc-add')" v-if="!savingUpdate" style="width:150px;">
                                                                        <span v-if="!showAddItems"><font-awesome-icon  icon="fa-solid fa-plus"/> Add</span>
                                                                        <span v-else><font-awesome-icon icon="fa-solid fa-rotate-left"/> Return</span>
                                                                    </button>
                                                                </div>
                                                            </th>
                                                        </tr>
                                                        <tr>
                                                            <th>Description</th>
                                                            <th class="text-center fw-bold">Amount (₱)</th>
                                                            <th class="text-center fw-bold text-start">Action</th>
                                                        </tr>
                                                    </thead>

                                                    <tbody>
                                                        <tr v-if="!Object.keys(deductionOnly).length && !preLoading">
                                                            <td colspan="10" class="text-center text-danger fw-bold py-4">
                                                                No Billing Items Found
                                                            </td>
                                                        </tr>

                                                        <tr v-if="Object.keys(deductionOnly).length && !preLoading"
                                                            v-for="(c, index) in deductionOnly" :key="index">

                                                            <td class="text-start">
                                                                <input class="neu-input w-100" type="text" v-model="c.soa_desc"/>
                                                            </td>
                                                            <td class="text-center">
                                                                <input class="neu-input w-100" type="number" v-model.number="c.soa_price"/>
                                                            </td>
                                                            <td class="text-center fw-bold">
                                                                <div class="d-flex gap-1 w-100" v-if="!savingUpdate">
                                                                    <button class="neu-btn neu-red w-100" @click="updateStatement(c, 3, 'deduc-add')">
                                                                        <font-awesome-icon icon="fa-solid fa-trash"  />
                                                                    </button>
                                                                    <!-- <button class="neu-btn neu-green w-100" @click="updateStatement(c, 1, 'deduc-add')">
                                                                        <font-awesome-icon icon="fa-solid fa-save"  />
                                                                    </button> -->
                                                                </div>
                                                                <p v-else>Saving...</p>
                                                            </td>
                                                        </tr>
                                                        <tr>
                                                            <td class="fw-bold">Grand Total</td>
                                                            <td class="text-end fw-bold text-success" colspan="4">{{ pesoConverter(grandTotalDeduction) }}</td>
                                                        </tr>
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>
                                        <div class="tab-pane fade" id="scho" role="tabpanel" aria-labelledby="scho-tab">
                                            <div class="overflow-auto" style="height: 700px;">
                                                <table class="soa-summary-table">
                                                    <thead class="table-light">
                                                        <tr>
                                                            <th colspan="1">Add Sholarship</th>
                                                            <th colspan="4">
                                                                <div class="d-flex gap-2 w-100 align-items-center justify-content-end">
                                                                    <input class="neu-input w-100" type="text" v-model="schoDesc"/>
                                                                    <select class="neu-input neu-select" v-model="schoType">
                                                                        <option disabled value="">Select Type</option>
                                                                        <option value="1">Percentage</option>
                                                                        <option value="2">Fixed Amount</option>
                                                                    </select>
                                                                    <input class="neu-input w-100" type="number" v-model.number="schoValue" width="120px"/>
                                                                    <button class="neu-btn neu-blue p-2" @click="updateStatement(null, 2, 'scho-add')" v-if="!savingUpdate" style="width:150px;">
                                                                        <span v-if="!showAddItems"><font-awesome-icon  icon="fa-solid fa-plus"/> Add</span>
                                                                        <span v-else><font-awesome-icon icon="fa-solid fa-rotate-left"/> Return</span>
                                                                    </button>
                                                                </div>
                                                            </th>
                                                        </tr>
                                                        <tr>
                                                            <th>Description</th>
                                                            <th class="text-center fw-bold">Type</th>
                                                            <th class="text-center fw-bold">Amount (₱)</th>
                                                            <th class="text-center fw-bold text-start" width="120px">Action</th>
                                                        </tr>
                                                    </thead>

                                                    <tbody>
                                                        <tr v-if="!Object.keys(scholarshipDetails).length && !preLoading">
                                                            <td colspan="10" class="text-center text-danger fw-bold py-4">
                                                                No Billing Items Found
                                                            </td>
                                                        </tr>

                                                        <tr v-if="Object.keys(scholarshipDetails).length && !preLoading"
                                                            v-for="(c, index) in scholarshipDetails" :key="index">

                                                            <td class="text-start">
                                                                {{ c.sch_description }}
                                                            </td>
                                                            <td class="text-center">
                                                                {{ c.sch_type == 1? 'Percent' : 'Fixed' }}
                                                            </td>
                                                            <td class="text-center">
                                                                {{ c.sch_type == 1? c.sch_value+' %' : pesoConverter(c.sch_value) }}
                                                            </td>
                                                            <td class="text-center fw-bold">
                                                                <div class="d-flex gap-1 w-100" v-if="!savingUpdate">
                                                                    <button class="neu-btn neu-red w-100" @click="updateStatement(c, 3, 'scho-add')">
                                                                        <font-awesome-icon icon="fa-solid fa-trash"  />
                                                                    </button>
                                                                    <!-- <button class="neu-btn neu-green w-100" @click="updateStatement(c, 1, 'scho-add')">
                                                                        <font-awesome-icon icon="fa-solid fa-save"  />
                                                                    </button> -->
                                                                </div>
                                                                <p v-else>Saving...</p>
                                                            </td>
                                                        </tr>
                                                        <tr>
                                                            <td class="fw-bold">Grand Total Fixed</td>
                                                            <td class="text-end fw-bold text-success" colspan="4">{{ pesoConverter(grandTotalScholarship) }}</td>
                                                        </tr>
                                                        <tr>
                                                            <td class="fw-bold">Grand Total Percent</td>
                                                            <td class="text-end fw-bold text-success" colspan="4">{{ grandTotalScholarshipPercent }} %</td>
                                                        </tr>
                                                        
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>
                                        <div class="tab-pane fade show active" id="sum" role="tabpanel" aria-labelledby="sum-tab">
                                            <div class="overflow-auto" style="height: 700px;">
                                                <table class="soa-summary-table">
                                                    <thead>
                                                        <tr>
                                                            <th>Description</th>
                                                            <th class="text-end">Amount</th>
                                                        </tr>
                                                    </thead>


                                                    <tbody>

                                                        <!-- CHARGES -->
                                                        <tr class="section-row">
                                                            <td colspan="2">
                                                                <i class="fa-solid fa-plus-circle me-2"></i>
                                                                Charges
                                                            </td>
                                                        </tr>


                                                        <tr>
                                                            <td>
                                                                <span class="item-label">
                                                                    Lecture Cost
                                                                </span>
                                                            </td>
                                                            <td class="text-end amount-positive">
                                                                + {{ pesoConverter(totalLecCost) }}
                                                            </td>
                                                        </tr>


                                                        <tr>
                                                            <td>
                                                                <span class="item-label">
                                                                    Laboratory Cost
                                                                </span>
                                                            </td>
                                                            <td class="text-end amount-positive">
                                                                + {{ pesoConverter(totalLabCost) }}
                                                            </td>
                                                        </tr>


                                                        <tr>
                                                            <td>
                                                                <span class="item-label">
                                                                    Miscellaneous Cost
                                                                </span>
                                                            </td>
                                                            <td class="text-end amount-positive">
                                                                + {{ pesoConverter(totalMiscCost) }}
                                                            </td>
                                                        </tr>


                                                        <tr>
                                                            <td>
                                                                <span class="item-label">
                                                                    Custom Items
                                                                </span>
                                                            </td>
                                                            <td class="text-end amount-positive">
                                                                + {{ pesoConverter(totalCustomItemCost) }}
                                                            </td>
                                                        </tr>


                                                        <tr>
                                                            <td>
                                                                <span class="item-label">
                                                                    Other Charges
                                                                </span>
                                                            </td>
                                                            <td class="text-end amount-positive">
                                                                + {{ pesoConverter(totalCharges) }}
                                                            </td>
                                                        </tr>



                                                        

                                                        <!-- DISCOUNTS -->
                                                        <tr class="section-row deduction">
                                                            <td colspan="2">
                                                                <i class="fa-solid fa-minus-circle me-2"></i>
                                                                Discounts & Deductions
                                                            </td>
                                                        </tr>


                                                        <tr>
                                                            <td>
                                                                Scholarship
                                                            </td>
                                                            <td class="text-end amount-negative">
                                                                - {{ pesoConverter(grandTotalScholarship + grandTotalScholarshipPercent) }}
                                                            </td>
                                                        </tr>
                                                        <!-- <tr>
                                                            <td>
                                                                Scholarship
                                                            </td>
                                                            <td class="text-end amount-negative">
                                                                - {{ pesoConverter(grandTotalScholarshipPercent) }}
                                                            </td>
                                                        </tr> -->
                                                        <tr>
                                                            <td>
                                                                Other Deductions
                                                            </td>
                                                            <td class="text-end amount-negative">
                                                                - {{ pesoConverter(totalDiscount) }}
                                                            </td>
                                                        </tr>

                                                        <tr>
                                                            <td>
                                                                Total Payments
                                                            </td>
                                                            <td class="text-end amount-negative">
                                                                - {{ pesoConverter(totalPayment) }}
                                                            </td>
                                                        </tr>

                                                        <!-- FORWADED BALANCE -->
                                                        <tr class="section-row deduction">
                                                            <td colspan="2">
                                                                <i class="fa-solid fa-minus-circle me-2"></i>
                                                                Previous Account Balances
                                                            </td>
                                                        </tr>


                                                        <template
                                                            v-for="(c, index) in accountRes.student_settlement"
                                                            :key="c.acs_id"
                                                        >
                                                            <tr v-if="parseFloat(c.acs_balance || 0) > 0">
                                                                <td>
                                                                    Account Set #{{ c.acs_enrid }}
                                                                </td>
                                                                <td class="text-end amount-negative">
                                                                    {{ pesoConverter(c.acs_balance) || '-' }}
                                                                </td>
                                                            </tr>
                                                        </template>
                                                    </tbody>


                                                    <tfoot>

                                                        <tr>
                                                            <td>
                                                                <strong>Total Tuition</strong>
                                                            </td>

                                                            <td class="text-end">
                                                                <div class="grand-total">

                                                                    <h5 class="m-0 fw-bold">
                                                                        <!-- {{
                                                                            pesoConverter(
                                                                                (totalLecCost + totalLabCost + totalMiscCost + totalCustomItemCost + grandTotalOtherCharges) -
                                                                                (grandTotalScholarship + deductionFromSoa)
                                                                            )
                                                                        }} -->
                                                                        {{ pesoConverter(grandTotal) }}
                                                                    </h5>

                                                                </div>
                                                            </td>
                                                        </tr>

                                                    </tfoot>
                                                </table>
                                            </div>
                                        </div>
                                        <div class="tab-pane fade" id="permit" role="tabpanel" aria-labelledby="permit-tab">
                                            <div class="overflow-auto" style="height: 700px;">
                                                <div class="d-flex flex-column">
                                                    <div class="">
                                                        <table class="soa-summary-table w-100">
                                                            <thead>
                                                                <tr>
                                                                    <th class="text-start" colspan="6">Payment Plan</th>
                                                                </tr>
                                                                <tr>
                                                                    <th class="text-start">Term</th>
                                                                    <th class="text-start">Term Plan</th>
                                                                    <th class="text-start">Amount Paid</th>
                                                                    <th class="text-start">Balance</th>
                                                                    <th class="text-start">Status</th>
                                                                    <th class="text-start" v-if="modeID===2">Permit</th>
                                                                </tr>
                                                            </thead>
                                                            <tbody>
                                                                <tr>
                                                                    <td :class="prelimBalanceAmount == 0? 'text-start bg-success-subtle text-success align-middle':'text-start align-middle'">Prelim</td>
                                                                    <td :class="prelimBalanceAmount == 0? 'text-start bg-success-subtle text-success align-middle':'text-start align-middle'">{{ pesoConverter(prelimAmount) }}</td>
                                                                    <td :class="prelimBalanceAmount == 0? 'text-start bg-success-subtle text-success align-middle':'text-start align-middle'">{{ pesoConverter(prelimAmount - prelimBalanceAmount) }}</td>
                                                                    <td :class="prelimBalanceAmount == 0? 'text-start bg-success-subtle text-success align-middle':'text-start align-middle'">{{ pesoConverter(prelimBalanceAmount) }}</td>
                                                                    <td :class="prelimBalanceAmount == 0? 'text-center bg-success-subtle text-success fw-bold':'text-center text-danger fw-bold bg-danger-subtle'">{{ prelimBalanceAmount == 0 ? 'Paid' : 'Unpaid' }}</td>
                                                                    <td :class="prelimBalanceAmount == 0? 'text-start bg-success-subtle text-success align-middle':'text-start align-middle'" v-if="modeID===2">
                                                                        <button @click="setPermit(1)" class="neu-btn neu-purple p-2" type="button"> <font-awesome-icon icon="fa-solid fa-wrench"  /> Generate</button>
                                                                        <!-- <span v-else>{{ studentAccount[0].soa_headerid }}</span> -->
                                                                    </td>
                                                                </tr>
                                                                <tr>
                                                                    <td :class="midtermBalanceAmount == 0? 'text-start bg-success-subtle text-success align-middle':'text-start align-middle'">Midterm</td>
                                                                    <td :class="midtermBalanceAmount == 0? 'text-start bg-success-subtle text-success align-middle':'text-start align-middle'">{{ pesoConverter(midtermAmount) }}</td>
                                                                    <td :class="midtermBalanceAmount == 0? 'text-start bg-success-subtle text-success align-middle':'text-start align-middle'">{{ pesoConverter(midtermAmount - midtermBalanceAmount) }}</td>
                                                                    <td :class="midtermBalanceAmount == 0? 'text-start bg-success-subtle text-success align-middle':'text-start align-middle'">{{ pesoConverter(midtermBalanceAmount) }}</td>
                                                                    <td :class="midtermBalanceAmount == 0? 'text-center bg-success-subtle text-success fw-bold':'text-center text-danger fw-bold bg-danger-subtle'">{{ midtermBalanceAmount == 0 ? 'Paid' : 'Unpaid' }}</td>
                                                                    <td :class="midtermBalanceAmount == 0? 'text-start bg-success-subtle text-success align-middle':'text-start align-middle'" v-if="modeID===2">
                                                                        <button @click="setPermit(2)" class="neu-btn neu-purple p-2" type="button"> <font-awesome-icon icon="fa-solid fa-wrench"  /> Generate</button>
                                                                        <!-- <span v-else>{{ studentAccount[0].soa_headerid }}</span> -->
                                                                    </td>
                                                                </tr>
                                                                <tr>
                                                                    <td :class="preFinalBalanceAmount == 0? 'text-start bg-success-subtle text-success align-middle':'text-start align-middle'">Pre-Final</td>
                                                                    <td :class="preFinalBalanceAmount == 0? 'text-start bg-success-subtle text-success align-middle':'text-start align-middle'">{{ pesoConverter(preFinalAmount) }}</td>
                                                                    <td :class="preFinalBalanceAmount == 0? 'text-start bg-success-subtle text-success align-middle':'text-start align-middle'">{{ pesoConverter(preFinalAmount - preFinalBalanceAmount) }}</td>
                                                                    <td :class="preFinalBalanceAmount == 0? 'text-start bg-success-subtle text-success align-middle':'text-start align-middle'">{{ pesoConverter(preFinalBalanceAmount) }}</td>
                                                                    <td :class="preFinalBalanceAmount == 0? 'text-center bg-success-subtle text-success fw-bold':'text-center text-danger fw-bold bg-danger-subtle'">{{ preFinalBalanceAmount == 0 ? 'Paid' : 'Unpaid' }}</td>
                                                                    <td :class="preFinalBalanceAmount == 0? 'text-start bg-success-subtle text-success align-middle':'text-start align-middle'" v-if="modeID===2">
                                                                        <button @click="setPermit(3)" class="neu-btn neu-purple p-2" type="button" v-if="modeID===2"> <font-awesome-icon icon="fa-solid fa-wrench"  /> Generate</button>
                                                                        <!-- <span v-else>{{ studentAccount[0].soa_headerid }}</span> -->
                                                                    </td>
                                                                </tr>
                                                                <tr>
                                                                    <td :class="finalBalanceAmount == 0? 'text-start bg-success-subtle text-success align-middle':'text-start align-middle'">Finals</td>
                                                                    <td :class="finalBalanceAmount == 0? 'text-start bg-success-subtle text-success align-middle':'text-start align-middle'">{{ pesoConverter(finalAmount) }}</td>
                                                                    <td :class="finalBalanceAmount == 0? 'text-start bg-success-subtle text-success align-middle':'text-start align-middle'">{{ pesoConverter(finalAmount - finalBalanceAmount) }}</td>
                                                                    <td :class="finalBalanceAmount == 0? 'text-start bg-success-subtle text-success align-middle':'text-start align-middle'">{{ pesoConverter(finalBalanceAmount) }}</td>
                                                                    <td :class="finalBalanceAmount == 0? 'text-center bg-success-subtle text-success fw-bold':'text-center text-danger fw-bold bg-danger-subtle'">{{ finalBalanceAmount == 0 ? 'Paid' : 'Unpaid' }}</td>
                                                                    <td :class="finalBalanceAmount == 0? 'text-start bg-success-subtle text-success align-middle':'text-start align-middle'" v-if="modeID===2">
                                                                        <button @click="setPermit(4)" class="neu-btn neu-purple p-2" type="button" v-if="modeID===2"> <font-awesome-icon icon="fa-solid fa-wrench"  /> Generate</button>
                                                                        <!-- <span v-else>{{ studentAccount[0].soa_headerid }}</span> -->
                                                                    </td>
                                                                </tr>
                                                            </tbody>
                                                        </table>
                                                    </div>
                                                    <div class="" v-if="modeID===2">
                                                        <div class="mt-3 bg-secondary-subtle rounded p-2 d-flex flex-column justify-content-center align-items-center position-relative">
                                                            <div class="d-flex justify-content-center position-relative"
                                                                style=" width: 500px ; height: 700px;">
                                                                <div class="d-flex p-3">
                                                                    <div
                                                                        class="bg-white"
                                                                        id="printform"
                                                                        style="font-size: 10px; line-height: 1.2;"
                                                                    >
                                                                    <div v-if="tempWaterMark" class="">
                                                                        <span class="temporary-permit-watermark">Temporary</span>
                                                                    </div>
                                                                        <!-- HEADER -->
                                                                        <div class="text-center border-bottom p-2 fw-bold d-flex flex-column" :class="customClass">
                                                                            <span>STUDENT EXAMINATION PERMIT</span>
                                                                            <small class="fw-normal">{{studentAccount[0].soa_headerid}}</small>
                                                                        </div>

                                                                        

                                                                        <!-- STUDENT INFO -->
                                                                        <div class="p-1 border-bottom text-start text-regular mt-2">
                                                                            <div><strong>Name:</strong> {{ studentAccount[0].fullname }}</div>
                                                                            <div><strong>Course:</strong> {{ studentAccount[0].prog_name }}</div>
                                                                            <div><strong>Year / Section:</strong> {{ studentAccount[0].section_name }}</div>
                                                                            <div><strong>Term:</strong> {{ studentAccount[0].quarter_desc }}</div>
                                                                        </div>

                                                                        <!-- EXAM DETAILS -->
                                                                        <div class="p-1 border-bottom d-flex justify-content-between mt-2">
                                                                            <div><strong>Exam Type:</strong> {{ examType ? examType : 'N/A' }}</div>
                                                                            <div><strong>Date Issued:</strong> {{ formatDateTime(currentDate) }}</div>
                                                                        </div>

                                                                        <!-- SUBJECTS -->
                                                                        <div class="p-1 border-bottom mt-1">
                                                                            <div class="fw-bold text-centerx">Subjects Cleared</div>
                                                                            <table class="w-100 border mt-1 mb-1" style="font-size: 10px;">
                                                                                <thead>
                                                                                    <tr>
                                                                                        <th class="borders px-1">Code</th>
                                                                                        <th class="border px-1">Description</th>
                                                                                        <th class="border px-1">Signature</th>
                                                                                    </tr>
                                                                                </thead>
                                                                                <tbody>
                                                                                    <tr v-for="sub in studentAccountSubjects" :key="sub.soa_subjid">
                                                                                        <td class="border px-1">{{ sub.soa_subjcode }}</td>
                                                                                        <td class="border px-1">{{ sub.soa_desc }}</td>
                                                                                        <td class="border px-1"></td>
                                                                                    </tr>
                                                                                </tbody>
                                                                            </table>
                                                                        </div>

                                                                        <!-- FINANCIAL CLEARANCE -->
                                                                        <div class="p-1 text-end mt-2">
                                                                            <!-- <div>Total Payments: {{ pesoConverter(totalPayment) }}</div> -->
                                                                            <!-- <div>
                                                                                Balance:
                                                                                <span :class="grandTotal > 0 ? 'text-danger' : 'text-success'">
                                                                                    {{ pesoConverter(grandTotal) }}
                                                                                </span>
                                                                            </div> -->
                                                                            <div v-if="examType == 'Prelims'">
                                                                                Payment Status:
                                                                                    <span class="text-success" v-if="prelimBalanceAmount == 0">Paid</span>
                                                                                    <span class="text-danger" v-else>Not Paid</span>
                                                                            </div>
                                                                            <div v-if="examType == 'Midterms'">
                                                                                Payment Status:
                                                                                    <span class="text-success" v-if="midtermBalanceAmount == 0">Paid</span>
                                                                                    <span class="text-danger" v-else>Not Paid</span>
                                                                            </div>
                                                                            <div v-if="examType == 'Pre-Finals'">
                                                                                Payment Status:
                                                                                    <span class="text-success" v-if="preFinalBalanceAmount == 0">Paid</span>
                                                                                    <span class="text-danger" v-else>Not Paid</span>
                                                                            </div>
                                                                            <div v-if="examType == 'Finals'">
                                                                                Payment Status:
                                                                                    <span class="text-success" v-if="finalBalanceAmount == 0">Paid</span>
                                                                                    <span class="text-danger" v-else>Not Paid</span>
                                                                            </div>
                                                                        </div>

                                                                        <!-- CONDITIONS -->
                                                                        <div class="p-1 border-bottom text-start mt-2" style="font-size: 10px;">
                                                                            <div class="fw-bold text-center">CONDITIONS</div>
                                                                            <ol class="ps-3 mb-1">
                                                                                <li>This permit must be presented to the proctor before taking any examination.</li>
                                                                                <li>No permit, no exam policy strictly enforced.</li>
                                                                                <li>Alterations or erasures on this permit will render it <strong>INVALID</strong>.</li>
                                                                                <li>This permit is valid only for the examination period indicated.</li>
                                                                            </ol>
                                                                        </div>

                                                                        <!-- AUTHORIZATION -->
                                                                        <div class="p-1 text-center mt-2" style="font-size: 10px;">
                                                                            <div class="fw-bold mb-1">AUTHORIZATION</div>
                                                                            <div class="d-flex justify-content-between gap-1 w-100">
                                                                                <div class="text-center">
                                                                                    Prepared By<br/>
                                                                                    __________________________<br/>
                                                                                    Signature / Date
                                                                                </div>
                                                                                <div class="text-center">
                                                                                    Approved By<br/>
                                                                                    __________________________<br/>
                                                                                    Signature / Date
                                                                                </div>
                                                                            </div>

                                                                            <!-- <div class="mt-2">
                                                                                Official Seal / Stamp
                                                                            </div> -->

                                                                            <div class="mt-1 fst-italic">
                                                                                This document is system-generated and valid without signature if electronically issued.
                                                                            </div>
                                                                        </div>

                                                                    </div>
                                                                </div>

                                                                
                                                            </div>
                                                            <!-- ACTION BUTTON -->
                                                                <div class="position-absolute bg-dark w-100 bg-opacity-75 p-2 bottom-0 text-center">
                                                                    <button v-if="examType"
                                                                        @click="printPermit()"
                                                                        class="btn btn-sm btn-success"
                                                                        type="button"
                                                                        :disabled="!examType"
                                                                    >
                                                                        Print Permit
                                                                    </button>
                                                                    <small v-else class="text-white">-- Please Select Term First -- </small>
                                                                </div>
                                                        </div>

                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="tab-pane fade" id="pay" role="tabpanel" aria-labelledby="pay-tab">
                                            <div class="mt-3 overflow-auto payment-history-container">

                                                <div class="accordion accordion-flush" id="paymentAccordion">

                                                    <div class="accordion-item payment-item"
                                                        v-for="(c, index) in paymentDetails"
                                                        :key="index">

                                                        <h2 class="accordion-header">

                                                            <button
                                                                class="accordion-button collapsed payment-header"
                                                                type="button"
                                                                data-bs-toggle="collapse"
                                                                :data-bs-target="'#payment-'+index"
                                                                :aria-controls="'payment-'+index">

                                                                <div class="payment-header-content">

                                                                    <div>

                                                                        <div class="receipt-label">
                                                                            {{ c.acy_receipt == 1 ? 'PROVISIONAL RECEIPT' : 'OFFICIAL RECEIPT' }}
                                                                        </div>

                                                                        <div class="payment-title">
                                                                            {{ c.acy_billtype == 1 ? 'Tuition Payment' : 'Miscellaneous Payment' }}
                                                                        </div>

                                                                        <div class="payment-date">
                                                                            {{ formatDateTime(c.acy_datepaid) }}
                                                                        </div>

                                                                    </div>

                                                                    <div class="me-4 payment-total">
                                                                        {{ pesoConverter(c.acy_payment) }}
                                                                    </div>

                                                                </div>

                                                            </button>

                                                        </h2>

                                                        <div
                                                            :id="'payment-'+index"
                                                            class="accordion-collapse collapse border-0 border-top border-black"
                                                            data-bs-parent="#paymentAccordion" style="border-style: dashed !important;">

                                                            <div class="accordion-body">

                                                                <div class="payment-grid">

                                                                    <div class="payment-field">
                                                                        <label>Receipt Number</label>
                                                                        <span>{{ c.acy_series }}</span>
                                                                    </div>

                                                                    <div class="payment-field">
                                                                        <label>Payment Mode</label>

                                                                        <span
                                                                            class="payment-mode cash"
                                                                            v-if="c.acy_mode==1">
                                                                            Cash
                                                                        </span>

                                                                        <span
                                                                            class="payment-mode bank"
                                                                            v-if="c.acy_mode==2">
                                                                            Bank Transfer
                                                                        </span>

                                                                        <span
                                                                            class="payment-mode cheque"
                                                                            v-if="c.acy_mode==3">
                                                                            Cheque
                                                                        </span>

                                                                    </div>

                                                                    <div class="payment-field">
                                                                        <label>Cashier</label>
                                                                        <span>{{ c.cashier_name }}</span>
                                                                    </div>

                                                                    <div class="payment-field">
                                                                        <label>Description</label>

                                                                        <span>
                                                                            {{ c.acy_billtype == 1 ? 'Tuition Fee' : c.acf_desc }}
                                                                        </span>

                                                                    </div>

                                                                </div>

                                                                <div
                                                                    class="payment-extra"
                                                                    v-if="
                                                                        c.acy_cheque_bank ||
                                                                        c.acy_cheque_no ||
                                                                        c.acy_transferred_bank ||
                                                                        c.acy_bank_no
                                                                    ">

                                                                    <div class="extra-title">
                                                                        Transaction Details
                                                                    </div>

                                                                    <div class="payment-grid">

                                                                        <div
                                                                            class="payment-field"
                                                                            v-if="c.acy_cheque_bank">

                                                                            <label>Bank</label>
                                                                            <span>{{ c.acy_cheque_bank }}</span>

                                                                        </div>

                                                                        <div
                                                                            class="payment-field"
                                                                            v-if="c.acy_cheque_no">

                                                                            <label>Reference / Cheque No.</label>
                                                                            <span>{{ c.acy_cheque_no }}</span>

                                                                        </div>

                                                                        <div
                                                                            class="payment-field"
                                                                            v-if="c.acy_transferred_bank">

                                                                            <label>Transferred To</label>
                                                                            <span>{{ c.acy_transferred_bank }}</span>

                                                                        </div>

                                                                        <div
                                                                            class="payment-field"
                                                                            v-if="c.acy_bank_no">

                                                                            <label>Account Number</label>
                                                                            <span>{{ c.acy_bank_no }}</span>

                                                                        </div>

                                                                    </div>

                                                                </div>

                                                            </div>

                                                        </div>

                                                    </div>

                                                </div>

                                            </div>

                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="d-flex flex-column justify-content-center align-items-center w-100 p-3 neu-card-inner" style="height: 770px;" v-else>
                                <NeuLoader2 />
                            </div>
                        </div>
                        <div class="col-lg-9 col-md-12"  v-if="showModule == 2">
                            <AccountingPaymentModal :accountData="studentPayment" :demoData="demograph" :billTypeData="1" />
                        </div>
                        <div class="col-lg-9 col-md-12"  v-if="showModule == 3">
                            <div class="d-flex flex-column w-100 p-3 neu-card-inner" style="height: 770px;" v-if="!loadingKeepItems">
                                <div>
                                    <ul class="nav nav-tabs" id="myTab" role="tablist">
                                        <li class="nav-item" role="presentation">
                                            <button class="nav-link text-dark active" id="accounts-tab" data-bs-toggle="tab" data-bs-target="#accounts" type="button" role="tab" aria-controls="accounts" aria-selected="true">Accounts</button>
                                        </li>
                                        <!-- <li class="nav-item" role="presentation">
                                            <button class="nav-link text-dark" id="profile-tab" data-bs-toggle="tab" data-bs-target="#profile" type="button" role="tab" aria-controls="profile" aria-selected="false">Forwarded Balance</button>
                                        </li>
                                        <li class="nav-item" role="presentation">
                                            <button class="nav-link text-dark" id="contact-tab" data-bs-toggle="tab" data-bs-target="#contact" type="button" role="tab" aria-controls="contact" aria-selected="false">Account History</button>
                                        </li> -->
                                    </ul>
                                    <div class="tab-content" id="myTabContent">
                                        <div class="tab-pane fade show active" id="accounts" role="tabpanel" aria-labelledby="accounts-tab">
                                            <div class="overflow-auto w-100"  style="height: 700px;">
                                                <table class="soa-summary-table">
                                                    <thead class="table-light">
                                                        <tr>
                                                            <th class="text-center">Account</th>
                                                            <th class="text-center">Amount</th>
                                                            <th class="text-center">Remaining Balance</th>
                                                            <th class="text-center">Last Date Setteled</th>
                                                            <th class="text-center fw-bold">Remaining Amount (₱)</th>
                                                            <th class="text-center fw-bold">Status</th>
                                                            <!-- <th class="text-end fw-bold">Action</th> -->
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        <tr v-if="!Object.keys(accountRes.student_settlement).length && !preLoading">
                                                            <td colspan="8" class="text-center text-danger fw-bold py-4">
                                                                No Billing Items Found
                                                            </td>
                                                        </tr>

                                                        <tr v-if="Object.keys(accountRes.student_settlement).length && !preLoading"
                                                            v-for="(c, index) in accountRes.student_settlement" :key="index">

                                                            <td class="text-start">Account Set #{{ c.acs_enrid }}</td>
                                                            <td class="text-end">{{ pesoConverter(c.acs_amount) || '-' }}</td>
                                                            <td class="text-end">{{ pesoConverter(c.acs_balance) || '-' }}</td>
                                                            <td class="text-end">{{ c.acs_datesettled || '-' }}</td>
                                                            <td class="text-end">{{ pesoConverter(c.acs_balance) || '-' }}</td>
                                                            <td :class="getAccountStatusClass(c.acs_status)">{{ getAccountStatus(c.acs_status) }}</td>

                                                        </tr>
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>
                                        <div class="tab-pane fade" id="profile" role="tabpanel" aria-labelledby="profile-tab">
                                            
                                        </div>
                                        <div class="tab-pane fade" id="contact" role="tabpanel" aria-labelledby="contact-tab">
                                            
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="d-flex flex-column justify-content-center align-items-center w-100 p-3 neu-card-inner" style="height: 770px;" v-else>
                                <NeuLoader2 />
                            </div>
                        </div>
                        <div class="col-lg-9 col-md-12"  v-if="showModule == 4">
                            <div class="neu-card-inner" v-if="!assessing" >
                                <div class="w-100 p-3 overflow-auto" style="height: 770px;">
                                    <div class="w-100 d-flex flex-column justify-content-center align-items-center">
                                        <statementOfAccount 
                                            :headerData="selectedAccountHeader" 
                                            :subjectsData="subjectsOnly" 
                                            :miscData="filteredMisc"
                                            :totalLecCostData="totalLecCost"
                                            :totalLabCostData="totalLabCost"
                                            :totalMiscCostData="totalMiscCost"
                                            :totalCustomItemCostData="totalCustomItemCost"
                                            :totalChargesData="totalCharges"
                                            :grandTotalScholarshipData="grandTotalScholarship"
                                            :grandTotalScholarshipPercentData="grandTotalScholarshipPercent"
                                            :totalDiscountData="totalDiscount"
                                            :totalPaymentData="totalPayment"
                                            :grandTotalData="grandTotal"
                                            :accountResData="accountRes"
                                            :paymentDetailsData="paymentDetails"
                                            :acsIdData="selectedAcsId"
                                            />
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- PAYMENT -->
            <!-- <div v-if="showPaymentModal" class="">
               
                <div class="text-center">
                    <p class="mb-0 fw-bold">Account Settlement</p>
                </div>

                <div class="neu-card p-3 mt-3">
                    <AccountingPaymentModal :accountData="studentPayment" :demoData="demograph" :billTypeData="1" />
                </div>
            </div> -->

        </div>
    </div>
</template>
<style scoped>
    .account-note {
        display: flex;
        align-items: flex-start;
        gap: 12px;
        padding: 14px 16px;
        margin-top: 12px;
        background: #f8f9fc;
        border-left: 4px solid #1fd894;
        border-radius: 12px;
        color: #495057;
        font-size: 14px;
    }

    .account-note i {
        color: #058657;
        font-size: 18px;
        margin-top: 2px;
    }

    .account-note strong {
        color: #058657;
        display: block;
        margin-bottom: 4px;
    }

    .account-note p {
        margin: 0;
        line-height: 1.5;
}

.profile-wrapper {
    width: 150px;
    height: 150px;
    padding: 8px;
    border-radius: 10%;
    background: #edeef7;
    box-shadow:
        8px 8px 16px #c9cad1,
        -8px -8px 16px #ffffff;
}


.profile-image {
    width: 100%;
    height: 100%;
    object-fit: cover;
    border-radius: 10%;
}


.badge {
    background: #1fd894;
    color: #075c3d;
    font-size: .75rem;
}


.student-info {
    display: flex;
    flex-direction: column;
    gap: 12px;
}


.info-item {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 10px;
    border-radius: 14px;
    background: #edeef7;
    box-shadow:
        inset 3px 3px 6px rgba(0,0,0,.08),
        inset -3px -3px 6px rgba(255,255,255,.8);
}


.info-item i {
    width: 25px;
    text-align: center;
    color: #058657;
    font-size: 1rem;
}


.info-item small {
    display:block;
    color:#777;
    font-size:.72rem;
}


.info-item strong {
    display:block;
    font-size:.85rem;
    color:#333;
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


.section-row td {
    background:transparent !important;
    box-shadow:none !important;
    font-size:.75rem;
    text-transform:uppercase;
    font-weight:700;
    color:#058657;
    padding-top:18px;
}


.section-row.deduction td {
    color:#dc3545;
}


.amount-positive {
    color:#058657;
    font-weight:700;
}


.amount-negative {
    color:#dc3545;
    font-weight:700;
}


.grand-total {
    display:inline-block;
    padding:12px 22px;
    border-radius:15px;
    background:#1fd894;
    color:#075c3d;
 

    box-shadow:
        5px 5px 10px rgba(0,0,0,.15),
        -5px -5px 10px rgba(255,255,255,.8);
}


.soa-title-icon {
    width:40px;
    height:40px;
    border-radius:12px;
    display:flex;
    justify-content:center;
    align-items:center;
    margin-right:12px;

    background:#edeef7;
    color:#058657;

    box-shadow:
        inset 3px 3px 6px rgba(0,0,0,.1),
        inset -3px -3px 6px white;
}

.payment-history-container{
    height:700px;
    padding-right:5px;
}

.payment-item{
    margin-bottom:15px;
    border-radius:14px !important;
    overflow:hidden;
    border:1px solid #e8e8e8 !important;
    background:#fff;
    box-shadow:0 3px 12px rgba(0,0,0,.05);
}

.payment-header{
    background:#fff !important;
    padding:18px 20px;
    transition:.25s;
}

.payment-header:not(.collapsed){
    background:#f7fbff !important;
}

.payment-header:hover{
    background:#fafafa !important;
}

.payment-header:focus{
    box-shadow:none;
}

.payment-header-content{
    width:100%;
    display:flex;
    justify-content:space-between;
    align-items:center;
}

.receipt-label{
    font-size:.72rem;
    font-weight:700;
    letter-spacing:1px;
    color:#999;
    margin-bottom:4px;
}

.payment-title{
    font-size:1.05rem;
    font-weight:700;
    color:#2b2b2b;
}

.payment-date{
    margin-top:4px;
    font-size:.82rem;
    color:#777;
}

.payment-total{
    font-size:1.45rem;
    font-weight:700;
    color:#1fd894;
    white-space:nowrap;
}

.accordion-body{
    background:#fcfcfc;
}

.payment-grid{
    display:grid;
    grid-template-columns:repeat(auto-fit,minmax(220px,1fr));
    gap:18px;
}

.payment-field{
    display:flex;
    flex-direction:column;
}

.payment-field label{
    font-size:.74rem;
    color:#999;
    margin-bottom:4px;
    font-weight:600;
    text-transform:uppercase;
    letter-spacing:.5px;
}

.payment-field span{
    font-size:.96rem;
    font-weight:600;
    color:#333;
}

.payment-mode{
    display:inline-flex;
    align-items:center;
    justify-content:center;
    width:max-content;
    padding:6px 14px;
    border-radius:999px;
    font-size:.78rem;
    font-weight:700;
}

.payment-mode.cash{
    background:#e9f8ef;
    color:#15803d;
}

.payment-mode.bank{
    background:#edf4ff;
    color:#2563eb;
}

.payment-mode.cheque{
    background:#fff5e6;
    color:#d97706;
}

.payment-extra{
    margin-top:25px;
    padding-top:20px;
    border-top:1px dashed #d8d8d8;
}

.extra-title{
    font-size:.9rem;
    font-weight:700;
    margin-bottom:15px;
    color:#555;
}

@media(max-width:768px){

    .payment-header-content{
        flex-direction:column;
        align-items:flex-start;
        gap:12px;
    }

    .payment-total{
        font-size:1.25rem;
    }

}
</style>