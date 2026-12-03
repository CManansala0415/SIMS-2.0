
<script setup>
import { ref, onMounted, computed } from 'vue';
import { getUserID } from "../../../../routes/user.js";
import {
    getCurriculumSubject,
    getEnrollment,
    getMilestone, 
    addMilestone,
    updateEnrollment,
    updateMilestone,
    getCommandUpdateCurriculum,
    getEnrollmentSchedule,
    getLaunchChecker,
    getPaymentDetails,
    getTotalCharges,
    getStudentAccount,
    getScholarshipDetails
} from "../../../Fetchers.js";
import {
    pdfGenerator,
    pdfGeneratorEnrollment,
    pesoConverter,
    pdfAutoPrintA4,
    formatDateTime
} from "../../../Generators.js";
import { useRouter, useRoute } from 'vue-router'

const router = useRouter();
const route = useRoute();
const path = computed(() => route.path)

const props = defineProps({
    headerData: {
    },
    subjectsData:{
    },
    miscData:{
    },
    totalLecCostData:{
    },
    totalLabCostData:{
    },
    totalMiscCostData:{
    },
    totalCustomItemCostData:{
    },
    totalChargesData:{
    },
    grandTotalScholarshipData:{
    },
    grandTotalScholarshipPercentData:{
    },
    totalDiscountData:{
    },
    totalPaymentData:{
    },
    grandTotalData:{
    },
    accountResData:{
    },
    paymentDetailsData:{
    },
    acsIdData:{
    }
})

const studentData = computed(() => {
    return props.headerData
});
const subjectsOnly = computed(() => {
    return props.subjectsData
});
const miscOnly = computed(() => {
    return props.miscData
});
const totalLecCost = computed(() => {
    return props.totalLecCostData
});
const totalLabCost = computed(() => {
    return props.totalLabCostData
});
const totalMiscCost = computed(() => {
    return props.totalMiscCostData
});
const totalCustomItemCost = computed(() => {
    return props.totalCustomItemCostData
});
const totalCharges = computed(() => {
    return props.totalChargesData
});
const grandTotalScholarship = computed(() => {
    return props.grandTotalScholarshipData
});
const grandTotalScholarshipPercent = computed(() => {
    return props.grandTotalScholarshipPercentData
});
const totalDiscount = computed(() => {
    return props.totalDiscountData
});
const totalPayment = computed(() => {
    return props.totalPaymentData
});
const grandTotal = computed(() => {
    return props.grandTotalData
});
const accountRes = computed(() => {
    return props.accountResData
});
const paymentDetails = computed(() => {
    return props.paymentDetailsData
});
const accountId = computed(() => {
    return props.acsIdData
});

const getTotalLab = (lab, price, unit) => {
    let total_lab = 0;

    if (unit == 1 || unit == 2 || unit == 3) {
        total_lab = Number(lab) || 0;
    } else {
        total_lab = (Number(lab) || 0) * 3;
    }

    return total_lab * (Number(price) || 0);
};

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


const activeAccount = ref([])
const totalTuitionUntouched = ref(0)

onMounted(()=>{
    activeAccount.value = accountRes.value.student_settlement.filter((e)=>{
        return e.acs_id == accountId.value
    })

    totalTuitionUntouched.value = parseFloat(activeAccount.value[0].acs_amount) + parseFloat(activeAccount.value[0].acs_forwarded)
    // console.log(totalTuitionUntouched.value)
})

const downloadPdf = () => {
    // var element = document.getElementById('printform');
    // html2pdf(element);
    Swal.fire({
        title: "Generating File...",
        text: "Please wait while we prepare your forms.",
        allowOutsideClick: false,
        didOpen: () => Swal.showLoading()
    });

    let name = studentData.value.student_id + '_' + studentData.value.quarter_desc
    pdfGeneratorEnrollment(name, 'a4', 'portrait', 0.1)
    // Swal.fire({
    //     icon: "success",
    //     title: "Download Complete",
    //     text: "Check your file manager, refreshing the page",
    // }).then(() => {
    //     location.reload()
    // });

    setTimeout(() => {
        Swal.close();
        location.reload();
    }, 1000);

}

const printDocument = async() =>{
        Swal.fire({
            title: "Generating File...",
            text: "Please wait while we prepare your forms.",
            allowOutsideClick: false,
            didOpen: () => Swal.showLoading()
        });

        let name = "cor";
        let receiptWidth = 8.27; // in inches, your receipt width

        try {
            const pdfBlob = await pdfAutoPrintA4(name, receiptWidth, "portrait", 0.1);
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
            location.reload();
        }, 1000);
}

</script>
<template>
    <div class="paper bg-opaque" style="font-size:10px" id="printform">
        <div class="m-4 bg-white bg-opacity-50 p-4">
            <table class="table bg-opacity-50 " style="text-transform:uppercase">
                <thead>
                    <tr>
                        <th class="align-middle">
                            <img src="/img/clcst_logo.png" height="60px" width="60px" alt="...">
                        </th>
                        <th class="align-middle text-center">
                            <p class="m-0">CENTRAL LUZON COLLEGE OF SCIENCE AND TECHNOLOGY, INC.
                                CELTECH COLLEGE</p>
                            <p class="m-0 fw-normal">B. Mendoza St., Brgy. Sto. Rosario, City of San
                                Fernando,
                                Pampanga, Philippines, 2000</p>
                            <p class="m-0 fw-normal">Tel. Nos: (045) 435-1495</p>
                            <p class="m-0 fw-normal">Founded 1959</p>
                        </th>
                        <th class="align-middle"><img src="/img/sims_logo.png" height="60px" width="60px" alt="...">
                        </th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td colspan="3">
                            <div class="d-flex flex-column text-center w-100">
                                <span class="fw-bold">STATEMENT OF ACCOUNT</span>
                                <span class="fw-bold">STUDENT'S COPY</span>
                                <span>{{ studentData.quarter_desc }}</span>
                                <!-- <span>No. SF-12606</span> -->
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <td colspan="3">
                            <table class="w-100">
                                <tbody>
                                    <tr>
                                        <td class="text-start align-middle">
                                            <img
                                                onerror="this.onerror=null; this.src='/img/profile_default.png';"
                                                :src="studentData.per_profile
                                                    ? 'http://sims.clcst.edu.local:8000/storage/profiles/' + studentData.per_profile
                                                    : '/img/profile_default.png'"
                                                class="object-fit border-2 border-gray-300 neu-card p-2"
                                                width="100"
                                                height="100"
                                            />
                                        </td>

                                        <td class="text-start align-middle">
                                            <div class="d-flex flex-column">
                                                <div>
                                                    <span style="text-transform:none">Name: </span>
                                                    <span class="fw-semibold">
                                                        {{ studentData.per_firstname }}
                                                        {{ studentData.per_middlename ? studentData.per_middlename : '' }}
                                                        {{ studentData.per_lastname }}
                                                        {{ studentData.per_suffixname ? studentData.per_suffixname : '' }}
                                                    </span>
                                                </div>

                                                <div>
                                                    <span style="text-transform:none">Student ID: </span>
                                                    <span class="fw-semibold">
                                                        {{ studentData.student_id }}
                                                    </span>
                                                </div>

                                                <div>
                                                    <span style="text-transform:none">Date: </span>
                                                    <span class="fw-semibold">
                                                        {{ studentData.soa_dateenrolled }}
                                                    </span>
                                                </div>

                                                <div>
                                                    <span style="text-transform:none">Course: </span>
                                                    <span class="fw-semibold">
                                                        {{ studentData.prog_name }}
                                                    </span>
                                                </div>
                                            </div>
                                        </td>

                                        <td class="text-start align-middle">
                                            <div class="d-flex flex-column">
                                                <div>
                                                    <span style="text-transform:none">Program: </span>
                                                    <span class="fw-semibold">
                                                        {{ studentData.program_desc }}
                                                    </span>
                                                </div>
                                                <div>
                                                    <span style="text-transform:none">Grade/Year: </span>
                                                    <span class="fw-semibold">
                                                        {{ studentData.gradelvl_desc }}
                                                    </span>
                                                </div>

                                                <div>
                                                    <span style="text-transform:none">Section: </span>
                                                    <span class="fw-semibold">
                                                        {{ studentData.sec_name ? studentData.sec_name : 'N/A' }}
                                                    </span>
                                                </div>
                                                <div>
                                                    <span style="text-transform:none">Semester: </span>
                                                    <span class="fw-semibold">
                                                        {{ studentData.quarter_desc }}
                                                    </span>
                                                </div>
                                                
                                            </div>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </td>
                    </tr>
                </tbody>
            </table>
            <table class="w-100">
                <thead>
                    <tr>
                        <th style="background-color: #000000; width:150px"class="text-start text-white">Description</th>
                        <th style="background-color: #000000; width:50px" class="text-end fw-bold text-white">Amount</th>
                    </tr>
                </thead>


                <tbody>

                    <!-- CHARGES -->
                    <tr class="section-row fw-bold">
                        <td colspan="2">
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
                    <tr class="section-row deduction fw-bold">
                        <td colspan="2">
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
                    <tr class="section-row deduction fw-bold">
                        <td colspan="2">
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
                                {{ pesoConverter(c.acs_forwarded) || '-' }}
                            </td>
                        </tr>
                    </template>
                </tbody>


                <tfoot>
                    <tr class="boder-0 border-bottom">
                        <td>
                            <strong>Total Tuition</strong>
                        </td>

                        <td class="text-end">
                            <span class="">{{ pesoConverter(totalTuitionUntouched) }}</span>
                        </td>
                    </tr>

                    <tr>
                        <td>
                            <br/>
                            <strong>Remaining Balance</strong>
                        </td>
                        <td class="text-end">
                            <div class="grand-total">
                                <br/>
                                <span class="fw-bold text-danger">
                                    <!-- {{
                                        pesoConverter(
                                            (totalLecCost + totalLabCost + totalMiscCost + totalCustomItemCost + grandTotalOtherCharges) -
                                            (grandTotalScholarship + deductionFromSoa)
                                        )
                                    }} -->
                                    {{ pesoConverter(grandTotal) }}
                                </span>

                            </div>
                        </td>
                    </tr>

                </tfoot>
            </table>
            <table class="payment-table">

                <thead>
                    <tr>
                        <th class="text-start">Date</th>
                        <th class="text-center">Receipt No.</th>
                        <th class="text-center">Type</th>
                        <th class="text-center">Description</th>
                        <th class="text-center">Mode</th>
                        <th class="text-end">Amount</th>
                    </tr>
                </thead>
                <tbody>
                    <template
                        v-for="(c,index) in paymentDetails"
                        :key="index">
                        <tr>
                            <td class="text-start">{{ formatDateTime(c.acy_datepaid) }}</td>
                            <td class="text-center">{{ c.acy_series }}</td>
                            <td class="text-center">{{ c.acy_receipt==1 ? 'PR' : 'OR' }}</td>
                            <td class="text-center">{{ c.acy_billtype==1 ? 'Tuition Fee' : c.acf_desc }}</td>
                            <td class="text-center">
                                {{
                                    c.acy_mode==1
                                    ? 'Cash'
                                    : c.acy_mode==2
                                    ? 'Bank'
                                    : 'Cheque'
                                }}
                            </td>
                            <td class="text-end fw-bold">
                                {{ pesoConverter(c.acy_payment) }}
                            </td>
                        </tr>
                        <tr
                            class="payment-note"
                            v-if="
                                c.acy_cheque_bank ||
                                c.acy_cheque_no ||
                                c.acy_transferred_bank ||
                                c.acy_bank_no
                            ">
                            <td colspan="6">
                                <strong>Transaction:</strong>
                                <span v-if="c.acy_cheque_bank">
                                    • From: {{ c.acy_cheque_bank }}
                                </span>
                                <span v-if="c.acy_cheque_no">
                                    • Ref #: {{ c.acy_cheque_no }}
                                </span>
                                <span v-if="c.acy_transferred_bank">
                                    • From: {{ c.acy_transferred_bank }}
                                </span>
                                <span v-if="c.acy_bank_no">
                                    • Acct #: {{ c.acy_bank_no }}
                                </span>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
        <div class="w-100  p-4 mb-3">
            <div class="d-flex justify-content-between gap-2">
                <div class="p-3 ">
                    <span class="fst-italic">Prepared By:</span><br/>
                    <span class="fw-bold">Lyka Sarah Q. Salangsang</span><br/>
                    <span>Branch Bookkeeper</span>
                </div>
                <div class="p-3 ">
                    <span class="fst-italic">Approved By:</span><br/>
                    <span class="fw-bold">Lyka Sarah Q. Salangsang</span><br/>
                    <span>Branch Finance Officer</span>
                </div>
            </div>
        </div>
    </div>

    <button class="neu-btn neu-green p-2 w-50" @click="printDocument()">
        <font-awesome-icon icon="fa-solid fa-print"/> Print Document
    </button>
    <button class="neu-btn neu-blue p-2 w-50 mt-2" @click="downloadPdf()">
        <font-awesome-icon icon="fa-solid fa-file-pdf"/> Download Document
    </button>

</template>
<style lang="css" scoped>
.paper {
    width: 210mm;
    min-height: 290mm;
    /* background: white; */
    color: #333;
    /* padding: 35px; */
    font-family: Poppins, sans-serif;
    font-size: 13px;
    position: relative;
}
.payment-table{
    width:100%;
    border-collapse:collapse;
    margin-top:15px;
    font-size:10px;
}

.payment-table thead{
    background:#000000;
    color:#fff;
}

.payment-table td{
    border-bottom:1px solid #e3e3e3;
    vertical-align:top;
    padding: 5px;
}

/* .payment-table tbody tr:nth-child(even){
    background:#fafafa;
} */

.payment-table tbody tr:hover{
    background:#f5f8fc;
}

.payment-table td:last-child{
    color:#198754;
    font-weight:700;
}

/* .payment-note{
    background:#fcfcfc !important;
} */

.payment-note td{
    font-size:10px;
    color:#666;
    border-bottom:1px solid #dcdcdc;
    padding-top:4px;
    font-style:italic;
}

@media print{

    .payment-table{
        font-size:11px;
    }
    .payment-table thead{
        -webkit-print-color-adjust:exact;
        print-color-adjust:exact;
    }

}
</style>