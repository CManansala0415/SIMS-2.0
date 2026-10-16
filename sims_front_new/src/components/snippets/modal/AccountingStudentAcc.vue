<script setup>
import { ref, computed, onMounted, watch } from "vue"
import AccountingPaymentModal from "../modal/AccountingPaymentModal.vue"
import { getStudentAccount, getPaymentDetails, getScholarshipDetails, getDemograph, getOtherChargesDetails, getSubjectRate } from "../../Fetchers.js"
import { pesoConverter,formatDateTime, pdfGenerator, pdfAutoPrint } from "../../Generators.js"
import NeuLoader2 from "../loaders/NeuLoader2.vue"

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
/* ───────────── lifecycle ───────────── */
onMounted(async () => {
    preLoading.value = true

    getDemograph().then((res)=>{ // load the address first to maintain time
        demograph.value = res
    })

    const [accountRes, scholarshipRes, otherChargesRes] = await Promise.all([
        getStudentAccount(personID.value),
        getScholarshipDetails(personID.value),
        getOtherChargesDetails(personID.value)
    ])

    scholarshipDetails.value = scholarshipRes.joined.map(e => ({
        ...e,
        sch_total: e.sch_type == 1 ? e.sch_value / 100 : e.sch_value
    }))

    otherChargesDetails.value = otherChargesRes.joined.map(e => ({
        ...e,
        oth_total: e.oth_type == 2 ? e.oth_value / 100 : e.oth_value
    }))

    // console.log(accountRes)
    // console.log(scholarshipRes)
    // console.log(otherChargesDetails.value)
    console.log(scholarshipDetails.value)
    
    if (accountRes.student_account.length === 0) {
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
        studentAccounts.value = groupByAcsIdArray(accountRes.student_account)
        studentSettlements.value = accountRes.student_settlement || []
        selectedAcsId.value = studentAccounts.value[Object.keys(studentAccounts.value).length-1].soa_acsid ? studentAccounts.value[Object.keys(studentAccounts.value).length-1].soa_acsid : ''
        studentAccountSubjects.value = accountRes.student_account.filter((e)=>{
            if(e.soa_subjid != null){
                return e
            }
        })

        loadAccount()
        preLoading.value = false
    }

   

    
})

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


const subjectsOnly = ref([])
const miscOnly = ref([])
const deductionOnly = ref([])
const loadAccount = async () =>{
    preLoading.value = true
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

    //set data for headers
    selectedAccountHeader.value = filteredStudentAccount.value[0]
    studentAccount.value = filteredStudentAccount.value
    soaStatus.value = studentAccount.value.some(i => i.soa_status === 3)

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

    await recomputeAccountTotals()
    preLoading.value = false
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

    const defaultsubjrate = await getSubjectRate(1)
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

    const subtotal =
        totalLecCost.value +
        totalLabCost.value +
        totalMiscCost.value +
        totalCustomItemCost.value
 
    totalTuionFeeNodeduction.value = subtotal
    totalDiscount.value = subtotal * totalPercentDiscount.value + totalFixedDiscount.value
    totalCharges.value = totalTuition.value + (totalTuition.value * totalPercentOtherCharges.value) + totalFixedOtherCharges.value
    totalTuition.value = subtotal - totalDiscount.value
    grandTotal.value = (totalTuition.value + totalCharges.value) - totalPayment.value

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
}

const settlement = (mode) => {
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

    showPaymentModal.value = !showPaymentModal.value
    if (!showPaymentModal.value) window.stop()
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
            ((c.soa_lab_price || 0) * (c.soa_lab || 0)));
    }, 0);
});

const grandTotalMisc = computed(() => {
    return Object.values(miscOnly.value).reduce((total, c) => {
        return total + ((c.soa_price || 0) * (c.soa_quantity || 0));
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
    return Object.values(scholarshipDetails.value).reduce((total, s) => {
        return total + (Number(s.sch_total) || 0);
    }, 0);
});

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
                                    ({{ group.items.length }} items)
                                </option>

                            </select>
                        </div>
                        <div class="col-lg-9 col-md-12">
                            <div class="account-note">
                                <i class="fas fa-info-circle"></i>
                                <div class="row">
                                    <div class="col-lg-6 col-md-12">
                                        <strong>Account Selection Notice</strong>
                                        <p>
                                            Please select an account from the dropdown list to view all existing accounts 
                                            associated with this student. The latest account will be automatically selected 
                                            and displayed by default.
                                        </p>
                                    </div>
                                    <div class="col-lg-6 col-md-12 ">
                                        <div class="h-100 d-flex justify-content-end align-items-center fw-bold fs-5" v-if="grandTotal > 0">
                                            <!-- Alert if the account is not settled -->
                                            <div v-if="soaStatus" class="alert alert-warning w-100" role="alert">
                                                <span class="small-font">Account Not Settled!</span><br/>
                                                <span class="small-font fw-medium">
                                                This student was dropped during academic days and has a remaining balance!
                                                </span>
                                            </div>

                                            <div class="d-flex justify-content-end">
                                                <!-- Add Payment button only in mode 2 -->
                                                <button v-if="modeID === 1 && !showPaymentModal" type="button" @click="settlement(true)"
                                                    class="neu-btn neu-blue p-3">
                                                    <font-awesome-icon icon="fa-solid fa-cash-register"/> Add By Pass Payment
                                                </button>

                                                <button v-if="showPaymentModal" class="neu-btn neu-orange p-3" @click="settlement">
                                                    <font-awesome-icon icon="fa-solid fa-rotate-left"/> Return to Statement
                                                </button>

                                                <button v-if="modeID === 2 && !showPaymentModal" type="button" @click="settlement(false)"
                                                    class="neu-btn neu-blue p-3">
                                                    <font-awesome-icon icon="fa-solid fa-cash-register"/> Add Payment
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

            <div class="mt-3 w-100 neu-card p-4 text-start">

                <h6 class="mb-2 small-text">Account Assessment / Breakdown</h6>
                <hr/>
                <div class="mt-2">
                    <div class="row w-100">
                        <div class="col-lg-3 col-md-12 mb-md-3" style="height: 700px;">
                            <div class="neu-card p-3 h-100">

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

                                </div>

                            </div>
                        </div>
                        <div class="col-lg-9 col-md-12"  v-if="!showPaymentModal">
                            <div class="d-flex flex-column w-100 p-3 neu-card-inner" style="height: 700px;">
                                <div class="overflow-auto">
                                    <ul class="nav nav-tabs" id="myTab" role="tablist">
                                        <li class="nav-item" role="presentation">
                                            <button class="nav-link active" id="subjects-tab" data-bs-toggle="tab" data-bs-target="#subjects" type="button" role="tab" aria-controls="subjects" aria-selected="true">Subjects</button>
                                        </li>
                                        <li class="nav-item" role="presentation">
                                            <button class="nav-link" id="misc-tab" data-bs-toggle="tab" data-bs-target="#misc" type="button" role="tab" aria-controls="misc" aria-selected="false">Miscellaneous</button>
                                        </li>
                                        <li class="nav-item" role="presentation">
                                            <button class="nav-link" id="others-tab" data-bs-toggle="tab" data-bs-target="#others" type="button" role="tab" aria-controls="others" aria-selected="false">Other Charges</button>
                                        </li>
                                        <li class="nav-item" role="presentation">
                                            <button class="nav-link" id="deduc-tab" data-bs-toggle="tab" data-bs-target="#deduc" type="button" role="tab" aria-controls="deduc" aria-selected="false">Deductions</button>
                                        </li>
                                        <li class="nav-item" role="presentation">
                                            <button class="nav-link" id="scho-tab" data-bs-toggle="tab" data-bs-target="#scho" type="button" role="tab" aria-controls="scho" aria-selected="false">Scholarships</button>
                                        </li>
                                        <li class="nav-item" role="presentation">
                                            <button class="nav-link" id="sum-tab" data-bs-toggle="tab" data-bs-target="#sum" type="button" role="tab" aria-controls="sum" aria-selected="false">Total Summary</button>
                                        </li>
                                        <li class="nav-item" role="presentation">
                                            <button class="nav-link" id="permit-tab" data-bs-toggle="tab" data-bs-target="#permit" type="button" role="tab" aria-controls="permit" aria-selected="false">Permit / Terms</button>
                                        </li>
                                    </ul>
                                    <div class="tab-content" id="myTabContent">
                                        <div class="tab-pane fade show active" id="subjects" role="tabpanel" aria-labelledby="subjects-tab">
                                            <table class="soa-summary-table">
                                                <thead class="table-light">
                                                    <tr>
                                                        <th>Description</th>
                                                        <th class="text-end">Lec</th>
                                                        <th class="text-end">Lab</th>
                                                        <th class="text-end">Units</th>
                                                        <th class="text-end text-muted">Lec Rate</th>
                                                        <th class="text-end text-muted">Lab Rate</th>
                                                        <th class="text-end">Line Total</th>
                                                        <th class="text-end fw-bold">Amount (₱)</th>
                                                    </tr>
                                                </thead>

                                                <tbody>
                                                    <tr v-if="!Object.keys(subjectsOnly).length && !preLoading">
                                                        <td colspan="10" class="text-center text-danger fw-bold py-4">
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
                                                            <span >
                                                                {{ (c.soa_lec_price || 0) + (c.soa_lab_price || 0) }}
                                                            </span>
                                                        </td>

                                                        <td class="text-end fw-bold">
                                                            <span>
                                                                {{ pesoConverter(
                                                                    ((c.soa_lec_price || 0) * (c.soa_lec || 0)) +
                                                                    ((c.soa_lab_price || 0) * (c.soa_lab || 0))
                                                                ) }}
                                                            </span>
                                                        </td>
                                                    </tr>
                                                    <tr>
                                                        <td class="fw-bold">Grand Total</td>
                                                        <td class="text-end fw-bold text-success" colspan="7">{{ pesoConverter(grandTotalSubj) }}</td>
                                                    </tr>
                                                </tbody>

                                            </table>
                                        </div>
                                        <div class="tab-pane fade" id="misc" role="tabpanel" aria-labelledby="misc-tab">
                                            <table class="soa-summary-table">
                                                <thead class="table-light">
                                                    <tr>
                                                        <th>Description</th>
                                                        <th class="text-end">Qty</th>
                                                        <th class="text-end">Line Total</th>
                                                        <th class="text-end fw-bold">Amount (₱)</th>
                                                    </tr>
                                                </thead>

                                                <tbody>
                                                    <tr v-if="!Object.keys(miscOnly).length && !preLoading">
                                                        <td colspan="10" class="text-center text-danger fw-bold py-4">
                                                            No Billing Items Found
                                                        </td>
                                                    </tr>

                                                    <tr v-if="Object.keys(miscOnly).length && !preLoading"
                                                        v-for="(c, index) in miscOnly" :key="index">

                                                        <td class="text-start">
                                                            <span class="fst-italic">{{ c.soa_desc }}</span>
                                                        </td>

                                                        <td class="text-end">{{ c.soa_quantity || '-' }}</td>

                                                        <td class="text-end">
                                                            <span>
                                                                {{ pesoConverter(c.soa_price) }}
                                                            </span>
                                                        </td>

                                                        <td class="text-end fw-bold">
                                                            <span>
                                                                {{ pesoConverter(c.soa_price * c.soa_quantity) }}
                                                            </span>
                                                        </td>
                                                    </tr>
                                                    <tr>
                                                        <td class="fw-bold">Grand Total</td>
                                                        <td class="text-end fw-bold text-success" colspan="3">{{ pesoConverter(grandTotalMisc) }}</td>
                                                    </tr>
                                                </tbody>
                                            </table>
                                        </div>
                                        <div class="tab-pane fade" id="others" role="tabpanel" aria-labelledby="others-tab">
                                            <table class="soa-summary-table">
                                                <thead class="table-light">
                                                    <tr>
                                                        <th>Description</th>
                                                        <th class="text-end">Type</th>
                                                        <th class="text-end fw-bold">Amount (₱)</th>
                                                        <th class="text-end">Date Added</th>
                                                        <th class="text-end">Added By</th>
                                                    </tr>
                                                </thead>

                                                <tbody>
                                                    <tr v-if="!Object.keys(otherChargesDetails).length && !preLoading">
                                                        <td colspan="10" class="text-center text-danger fw-bold py-4">
                                                            No Billing Items Found
                                                        </td>
                                                    </tr>

                                                    <tr v-if="Object.keys(otherChargesDetails).length && !preLoading"
                                                        v-for="(o, index) in otherChargesDetails" :key="index">

                                                        <td class="text-start">
                                                            <span class="fst-italic">{{ o.oth_description }}</span>
                                                        </td>
                                                        <td class="text-end">
                                                            <span>
                                                                {{ o.oth_type == 1 ? 'Fixed Amount' : 'Percentage' }}
                                                            </span>
                                                        </td>
                                                        <td class="text-end">
                                                            <span>
                                                                {{ pesoConverter(o.oth_total) }}
                                                            </span>
                                                        </td>
                                                        <td class="text-end fw-bold">
                                                            <span>
                                                                {{ formatDateTime(o.oth_dateadded) }}
                                                            </span>
                                                        </td>
                                                        <td class="text-end">
                                                            <span>
                                                                {{ o.addedby_name }}
                                                            </span>
                                                        </td>
                                                    </tr>
                                                     <tr>
                                                        <td class="fw-bold">Grand Total</td>
                                                        <td class="text-end fw-bold text-success" colspan="4">{{ pesoConverter(grandTotalOtherCharges) }}</td>
                                                    </tr>
                                                </tbody>
                                            </table>
                                        </div>
                                        <div class="tab-pane fade" id="deduc" role="tabpanel" aria-labelledby="deduc-tab">
                                             <table class="soa-summary-table">
                                                <thead class="table-light">
                                                    <tr>
                                                        <th>Description</th>
                                                        <th class="text-end">Qty</th>
                                                        <th class="text-end">Line Total</th>
                                                        <th class="text-end fw-bold">Amount (₱)</th>
                                                    </tr>
                                                </thead>

                                                <tbody>
                                                    <tr v-if="!Object.keys(deductionOnly).length && !preLoading">
                                                        <td colspan="10" class="text-center text-danger fw-bold py-4">
                                                            No Billing Items Found
                                                        </td>
                                                    </tr>

                                                    <tr v-if="Object.keys(deductionOnly).length && !preLoading"
                                                        v-for="(d, index) in deductionOnly" :key="index">

                                                        <td class="text-start">
                                                            <span class="fst-italic">{{ d.soa_desc }}</span>
                                                        </td>

                                                        <td class="text-end">{{ d.soa_quantity || '-' }}</td>

                                                        <td class="text-end">
                                                            <span>
                                                                {{ pesoConverter(d.soa_price) }}
                                                            </span>
                                                        </td>

                                                        <td class="text-end fw-bold">
                                                            <span>
                                                                {{ pesoConverter(d.soa_price * d.soa_quantity) }}
                                                            </span>
                                                        </td>
                                                    </tr>
                                                    <tr>
                                                        <td class="fw-bold">Grand Total</td>
                                                        <td class="text-end fw-bold text-success" colspan="3">{{ pesoConverter(grandTotalDeduction) }}</td>
                                                    </tr>
                                                </tbody>
                                            </table>
                                        </div>
                                        <div class="tab-pane fade" id="scho" role="tabpanel" aria-labelledby="scho-tab">
                                            <table class="soa-summary-table">
                                                <thead class="table-light">
                                                    <tr>
                                                        <th>Description</th>
                                                        <th class="text-end">Type</th>
                                                        <th class="text-end fw-bold">Amount (₱)</th>
                                                        <th class="text-end">Date Added</th>
                                                        <th class="text-end">Added By</th>
                                                    </tr>
                                                </thead>

                                                <tbody>
                                                    <tr v-if="!Object.keys(scholarshipDetails).length && !preLoading">
                                                        <td colspan="10" class="text-center text-danger fw-bold py-4">
                                                            No Billing Items Found
                                                        </td>
                                                    </tr>

                                                    <tr v-if="Object.keys(scholarshipDetails).length && !preLoading"
                                                        v-for="(s, index) in scholarshipDetails" :key="index">

                                                        <td class="text-start">
                                                            <span class="fst-italic">{{ s.sch_description }}</span>
                                                        </td>
                                                        <td class="text-end">
                                                            <span>
                                                                {{ s.sch_type == 1 ? 'Percentage' : 'Fixed Amount' }}
                                                            </span>
                                                        </td>
                                                        <td class="text-end">
                                                            <span>
                                                                {{ pesoConverter(s.sch_total) }}
                                                            </span>
                                                        </td>
                                                        <td class="text-end fw-bold">
                                                            <span>
                                                                {{ formatDateTime(s.sch_dateadded) }}
                                                            </span>
                                                        </td>
                                                        <td class="text-end">
                                                            <span>
                                                                {{ s.addedby_name }}
                                                            </span>
                                                        </td>
                                                    </tr>
                                                    <tr>
                                                        <td class="fw-bold">Grand Total</td>
                                                        <td class="text-end fw-bold text-success" colspan="5">{{ pesoConverter(grandTotalScholarship) }}</td>
                                                    </tr>
                                                </tbody>
                                            </table>
                                        </div>
                                        <div class="tab-pane fade" id="sum" role="tabpanel" aria-labelledby="sum-tab">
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
                                                            + {{ pesoConverter(grandTotalOtherCharges) }}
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
                                                            - {{ pesoConverter(grandTotalScholarship) }}
                                                        </td>
                                                    </tr>


                                                    <tr>
                                                        <td>
                                                            Other Deductions
                                                        </td>
                                                        <td class="text-end amount-negative">
                                                            - {{ pesoConverter(deductionFromSoa) }}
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
                                        <div class="tab-pane fade" id="permit" role="tabpanel" aria-labelledby="permit-tab">
                                            <div class="row">
                                                <div class="col-lg-12 col-md-12">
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
                                                <div class="col-lg-12">
                                                    <div class="mt-3 bg-secondary-subtle rounded p-2 overflow-auto d-flex flex-column justify-content-center align-items-center position-relative" 
                                                        v-if="modeID===2">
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
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-9 col-md-12"  v-if="showPaymentModal">
                            <AccountingPaymentModal :accountData="studentPayment" :demoData="demograph" :billTypeData="1" />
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
</style>