<script setup>
import { ref, onMounted, computed } from 'vue';
import {
    getQuarter,
    getProgram,
    getGradelvl,
    getProgramList,
    getSection,
    getPriceDetails,
    getFeeDetails,
    getTransactionDetails,
    deleteItemRequest,
    getApplicant,
    getAcademicDefaults,
    renderItemRequest

} from "../Fetchers.js";
// import NeuLoader1 from '../snippets/loaders/NeuLoader1.vue';
import NeuLoader4 from '../snippets/loaders/NeuLoader4.vue';
import SkeletonTableLoader from '../snippets/loaders/SkeletonTableLoader.vue';
import SkeletonHeaderLoader from '../snippets/loaders/SkeletonHeaderLoader.vue';
import StudentRequestModal from '../snippets/modal/StudentRequestModal.vue';
// import RenderModal from '../snippets/modal/RenderItem.vue';
import { getUserID } from "../../routes/user";
import { useRouter, useRoute } from 'vue-router'
import SearchQR from '../snippets/tech/SearchQR.vue';

const router = useRouter();
const preLoading = ref(true)
const quarter = ref([])
const gradelvl = ref([])
const program = ref([])
const course = ref([])
const section = ref([])
const booting = ref('')
const bootingCount = ref(0)
const limit = ref(10)
const offset = ref(0)
const requestedItemsCount = ref(0)
const searchValue = ref('')
const userID = ref('')
const showRequestModal = ref(false)
const showRenderModal = ref(false)
const price = ref([])
const fee = ref([])
const requestedItems = ref([])
const students = ref([])
const emit = defineEmits(['fetchUser', 'doneLoading'])
const accessData = ref([])
const searchFname = ref('')
const searchMname = ref('')
const searchLname = ref('')

const booter = async () => {
    // getProgram().then((results) => {
    //     program.value = results
    //     booting.value = 'Loading Program...'
    //     bootingCount.value += 1
    // })
    // getProgramList().then((results) => {
    //     course.value = results
    //     booting.value = 'Loading Courses...'
    //     bootingCount.value += 1
    // })
    // getGradelvl().then((results) => {
    //     gradelvl.value = results
    //     booting.value = 'Loading Levels...'
    //     bootingCount.value += 1
    // })
    // getQuarter().then((results) => {
    //     quarter.value = results
    //     booting.value = 'Loading Quarters...'
    //     bootingCount.value += 1
    // })
    // getSection().then((results) => {
    //     section.value = results
    //     booting.value = 'Loading Sections...'
    //     bootingCount.value += 1
    // })
    getAcademicDefaults().then((results) => {
        gradelvl.value = results.gradelvl
        quarter.value = results.quarter
        course.value = results.course
        section.value = results.section
        booting.value = 'Loading Academic Information'
        bootingCount.value += 1
    })
    getPriceDetails().then((results) => {
        price.value = results
        booting.value = 'Loading Prices...'
        bootingCount.value += 1
    })
    getFeeDetails(0, 0).then((results) => {
        fee.value = results.data
        booting.value = 'Loading Fees...'
        bootingCount.value += 1
    })
    // getUserID().then((results) => {
    //     userID.value = results.account.data.id
    //     emit('fetchUser', results)
    //     booting.value = 'Loading Users...'
    //     bootingCount.value += 1
    // })
}


onMounted(async () => {
    window.stop()
    getUserID().then(async(results1) => {
        userID.value = results1.account.data.id
        emit('fetchUser', results1)
        accessData.value = results1.access
        try {
            preLoading.value = true
            await booter().then(() => {
                getTransactionDetails(limit.value, offset.value, searchFname.value, searchMname.value, searchLname.value, 1).then((results2) => {
                    requestedItems.value = results2.data.map((e) => {
                        let itemdesc = ''
                        let paystat = ''
                        let textcolor = ''
                        fee.value.forEach((f) => {
                            if (f.acf_id == e.acr_reqitem) {
                                itemdesc = f.acf_desc
                            }
                        })

                        if (e.acr_paystatus == 2) {
                            paystat = 'Paid'
                            textcolor = 'text-success fw-bold'
                        }
                        else if (e.acr_paystatus == 1) {
                            paystat = 'Partial'
                            textcolor = 'text-warning fw-bold'
                        }
                        else {
                            paystat = 'Unpaid'
                            textcolor = 'text-danger fw-bold'
                        }

                        return {
                            ...e,
                            acr_paystatusdesc: paystat,
                            paystat_color: textcolor,
                            acr_itemrequested: itemdesc
                        }

                    })


                    requestedItemsCount.value = results2.count
                    preLoading.value = false
                    emit('doneLoading', false)

                })
            })


        } catch (err) {
            // preLoading.value = false
            // alert('error loading the list default components')
            Swal.fire({
                icon: "error",
                title: "Oops...",
                text: "Something went wrong!",
                footer: '<a href="#" disabled>Have you checked your internet connection?</a>'
            }).then(()=>{
                preLoading.value = false
                emit('doneLoading', false)
            });
        }
    }).catch((err) => {
        // alert('Unauthorized Session, Please Log In')
        // Swal.fire({
        //     icon: "error",
        //     title: "Oops...",
        //     text: "Session expired, log in again",
        // }).then(()=>{
        //     router.push("/");
        //     window.stop()
        // });
    })
})


const paginate = (mode) => {
    searchFname.value = searchFname.value.trim()
    searchMname.value = searchMname.value.trim()
    searchLname.value = searchLname.value.trim()

    switch (mode) {
        case 'prev':
            if (offset.value <= 0) {
                offset.value = 0
            } else {
                requestedItems.value = []
                offset.value -= 10
                requestedItemsCount.value = 0
                preLoading.value = true
                getTransactionDetails(limit.value, offset.value, searchFname.value, searchMname.value, searchLname.value,3).then((results) => {
                    requestedItems.value = results.data
                    requestedItemsCount.value = results.count
                    preLoading.value = false
                })
            }
            break;
        case 'next':

            if (offset.value >= requestedItemsCount.value) {
                offset.value = requestedItemsCount.value
            } else {
                requestedItems.value = []
                offset.value += 10
                requestedItemsCount.value = 0
                preLoading.value = true
                getTransactionDetails(limit.value, offset.value, searchFname.value, searchMname.value, searchLname.value,3).then((results) => {
                    requestedItems.value = results.data
                    requestedItemsCount.value = results.count
                    preLoading.value = false
                })
            }
            break;
        case 'search':
            searchValue.value = searchValue.value.trim()
            if (searchValue.value || searchValue.value == '') {
                requestedItems.value = []
                offset.value = 0
                requestedItemsCount.value = 0
                preLoading.value = true
                getTransactionDetails(limit.value, offset.value, searchFname.value, searchMname.value, searchLname.value,3).then((results) => {
                    requestedItems.value = results.data
                    requestedItemsCount.value = results.count
                    preLoading.value = false
                }).catch((err) => {
                    // console.log(err)
                })
            } else {
                // alert('Please search a valid record')
                // preLoading.value = false
                Swal.fire({
                    title: "Search Failed",
                    text: "Please search a valid record",
                    icon: "error"
                }).then(()=>{
                    preLoading.value = false
                });
            }
            break;
    }
}



const search = () => {
    paginate('search')
}

const requestedItem = ref({
    acr_personid: '',
    acr_reqitem: '',
    acr_paytype: '',
    acr_paystatus: '',
})

const settlement = (data, mode) => {
    if (mode == 1) {
        showRequestModal.value = true
    } else if (mode == 2) {
       

        Swal.fire({
            title: "Render Request",
            text: "Are you sure you want to render this request? this action cannot be reverted.",
            icon: "warning",
            showCancelButton: true,
            confirmButtonColor: "#3085d6",
            cancelButtonColor: "#d33",
            confirmButtonText: "Yes, Im going to Render it!"
        }).then(async (result) => {
            if (result.isConfirmed) {
                preLoading.value = true
                Swal.fire({
                    title: "Saving Update...",
                    text: "Please wait while we process everything.",
                    allowOutsideClick: false,
                    didOpen: () => Swal.showLoading()
                });
                let upt = {
                    acr_id: data.acr_id,
                    acr_renderedby: userID.value,
                }
                renderItemRequest(upt).then((results) => {
                    if(results.status == 200){
                        Swal.fire({
                            title: "Render Success",
                            text: "Successfully rendered, refreshing the page",
                            icon: "success"
                        }).then(()=>{
                            Swal.close()
                            location.reload()
                        });
                    }else if (results.status == 400){
                        Swal.fire({
                            title: "Changes Detected",
                            text: "Cannot render this item. Changes has been detected. Please refresh the page",
                            icon: "warning"
                        }).then(()=>{
                            Swal.close()
                            location.reload()
                        });
                    }
                    else{
                        Swal.fire({
                            title: "Render Failed",
                            text: "Failed to render, please try again later",
                            icon: "error"
                        }).then(()=>{
                            Swal.close()
                            location.reload()
                        });
                    }
                })
            }
        });

    } else {
        // if (confirm("Are you sure you want to delete this item? this action cannot be reverted.") == true) {
        //     let del = {
        //         acr_id: data.acr_id,
        //         acr_updatedby: userID.value,
        //     }

        //     // getTransactionDetails(0,0, data.acr_id).then((results)=>{
        //     //     if(results.data[0].acr_status == 1){
        //     //       deleteItemRequest(del, 2).then((results)=>{
        //     //           alert('Successfully Removed')
        //     //           location.reload()
        //     //       })
        //     //     }else{
        //     //         alert('Cannot proceed payment. /n This Item is removed from registrar. Please refresh the page')
        //     //     }
        //     // })
        //     deleteItemRequest(del, 2).then((results) => {
        //         // alert('Successfully Removed')
        //         Swal.fire({
        //             title: "Update Success",
        //             text: "Successfully removed, refreshing the page",
        //             icon: "success"
        //         }).then(()=>{
        //             location.reload()
        //         });
        //     })
        // } else {
        //     return false;
        // }

        Swal.fire({
            title: "Delete Record",
            text: "Are you sure you want to delete this item? this action cannot be reverted.",
            icon: "warning",
            showCancelButton: true,
            confirmButtonColor: "#3085d6",
            cancelButtonColor: "#d33",
            confirmButtonText: "Yes, Im Delete it!"
        }).then(async (result) => {
            if (result.isConfirmed) {
                preLoading.value = true
                Swal.fire({
                    title: "Saving Update...",
                    text: "Please wait while we process everything.",
                    allowOutsideClick: false,
                    didOpen: () => Swal.showLoading()
                });
                let del = {
                    acr_id: data.acr_id,
                    acr_updatedby: userID.value,
                    acr_paystatus: data.acr_paystatus,
                }
                deleteItemRequest(del, 2).then((results) => {
                    // alert('Successfully Removed')
                    if(results.status == 204){
                        Swal.fire({
                            title: "Update Success",
                            text: "Successfully removed, refreshing the page",
                            icon: "success"
                        }).then(()=>{
                            location.reload()
                            Swal.close()
                        });
                    }else if (results.status == 400){
                        Swal.fire({
                            title: "Changes Detected",
                            text: "Cannot proceed payment. This Item is removed from registrar. Please refresh the page",
                            icon: "warning"
                        }).then(()=>{
                            location.reload()
                            Swal.close()
                        });
                    }
                    else{
                        Swal.fire({
                            title: "Update Failed",
                            text: "Failed to remove, please try again later",
                            icon: "error"
                        }).then(()=>{
                            location.reload()
                            Swal.close()
                        });
                    }
                   
                })
            }
        });
    }
}

const showQRScanner = ref(false)
const getData = (result) =>{
    // console.log(result)
    requestedItems.value = result
    showQRScanner.value = !showQRScanner
    document.getElementById('hideqrscanner').click();
}

</script>
<template>
    <div>
        <div class="p-3 mb-4 border-bottom">
            <h5 class=" text-uppercase fw-bold">Students Request</h5>
        </div>
        <!-- <div v-if="preLoading">
            <NeuLoader1/>
        </div> -->
        <div >
            <SkeletonHeaderLoader :elementcount="4" v-if="preLoading"/>
            <div v-else class="p-3 d-flex gap-2 justify-content-between mb-3">
                <div class="d-flex gap-2 justify-content-center align-content-center">
                    <input type="text" v-model="searchLname" @keyup.enter="search()"
                        class="neu-input" :disabled="preLoading?true:false" placeholder="Last Name"/>
                    <input type="text" v-model="searchMname" @keyup.enter="search()"
                        class="neu-input" :disabled="preLoading?true:false" placeholder="Middle Name"/>
                    <input type="text" v-model="searchFname" @keyup.enter="search()"
                        class="neu-input" :disabled="preLoading?true:false" placeholder="First Name"/>
                    <button @click="search()" type="button" class="neu-btn neu-blue" tabindex="-1" :disabled="preLoading?true:false">
                        <font-awesome-icon icon="fa-solid fa-magnifying-glass"/> Search
                    </button>
                    <button @click="showQRScanner = true" data-bs-toggle="modal" data-bs-target="#scanqrmodal" type="button" class="neu-btn neu-purple" tabindex="-1" :disabled="preLoading?true:false">
                        <font-awesome-icon icon="fa-solid fa-id-card"/> Scan QR 
                    </button>
                </div>
                <div class="d-flex flex-wrap justify-content-end gap-2">
                    <button tabindex="-1" data-bs-toggle="modal" data-bs-target="#addrequestmodal" @click="settlement('', 1)"
                        type="button" class="neu-btn neu-green" :disabled="preLoading? true:false">
                        <font-awesome-icon icon="fa-solid fa-add" /> Add New Request
                    </button>
                    
                </div>
            </div>

            <div class="table-responsive border p-3 small-font">
                <table class="neu-table mb-3 text-uppercase">
                    <thead>
                        <tr>
                            <th style="color:#555555">Request ID</th>
                            <th style="color:#555555">Requestor</th>
                            <th style="color:#555555">Requested Item</th>
                            <th style="color:#555555">Date Requested</th>
                            <th style="color:#555555">Payment Status</th>
                            <th style="color:#555555; text-align: center;">Commands</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-if="!preLoading && Object.keys(requestedItems).length" v-for="(req, index) in requestedItems">
                            <td class="align-middle">
                            {{ req.acr_id }}
                            </td>
                            <td class="align-middle">
                            {{ req.acr_personname }}
                            </td>
                            <td class="align-middle">
                            {{ req.acr_itemrequested }}
                            </td>
                            <td class="align-middle">
                            {{ req.acr_dateadded }}
                            </td>
                            <td class="align-middle">
                                <span :class="req.paystat_color">{{ req.acr_paystatusdesc }}</span>
                            </td>
                            <td v-if="accessData[2].useracc_modifying == 1" class="align-middle">
                                <div v-if="req.acr_status == 0" class="text-center">
                                    <span class="text-danger fw-bold">Cancelled</span>
                                </div>
                                <div v-else>
                                    <div v-if="req.acr_paystatus == 1 && req.acr_rendered == 1" class="text-center">
                                        <p class="text-success fw-bold">Completed</p>
                                    </div>
                                    <div v-else class="d-flex gap-1 align-content-center justify-content-center">
                                        <button title="Render Request" @click="settlement(req, 2)"
                                            v-if="req.acr_paystatus == 2 ? true : false" class="neu-btn-sm neu-white px-3">
                                            <font-awesome-icon icon="fa-solid fa-cash-register"/>&nbsp;Render
                                        </button>
                                        <button title="Delete Request" v-else @click="settlement(req, 3)" class="neu-btn-sm neu-white px-3">
                                            <font-awesome-icon icon="fa-solid fa-trash"/>&nbsp;Drop
                                        </button>
                                    </div>
                                </div>
                            </td>
                            <td v-else class="align-middle">
                                N/A
                            </td>
                        </tr>
                        <tr v-if="!preLoading && !Object.keys(requestedItems).length" style="text-transform: none;">
                            <td class="align-middle text-center" colspan="7">
                                <div class="d-flex flex-column justify-content-center align-items-center">
                                    <NeuLoader4/>
                                    <p class="fw-bold m-0">Nothing here yet!</p>
                                    <p>try adding something new.</p>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="preLoading && !Object.keys(requestedItems).length" v-for="a in 5">
                            <SkeletonTableLoader :tdcount="6" />
                        </tr>
                        <!-- <tr v-if="preLoading && !Object.keys(requestedItems).length" style="text-transform: none;">
                            <td class="align-middle" colspan="7">
                                <div class="m-3">
                                    <NeuLoader1 />
                                </div>
                            </td>
                        </tr> -->
                    </tbody>
                </table>
                <div class="d-flex justify-content-between align-content-center" v-if="!preLoading">
                    <div class="d-flex gap-1">
                        <button :disabled="offset == 0 ? true : false" @click="paginate('prev')"
                            class="btn btn-sm btn-secondary">Prev</button>
                        <button :disabled="Object.keys(requestedItems).length < 10 ? true : false" @click="paginate('next')"
                            class="btn btn-sm btn-secondary">Next</button>
                    </div>
                    <p class="">showing total of <span class="font-semibold">({{ requestedItemsCount }})</span> items
                    </p>
                </div>
            </div>
        </div>

    </div>

     <!-- Add Request Modal -->
     <div class="modal fade" id="addrequestmodal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1"
        aria-labelledby="staticBackdropLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="staticBackdropLabel">Request</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"
                        @click="showRequestModal = false"></button>
                </div>
                <div class="modal-body neu-bg">
                    <StudentRequestModal v-if="showRequestModal" :feeData="fee"/>
                </div>
                <div class="modal-footer d-flex justify-content-between">
                    <div class="form-group">
                        <small id="emailHelp" class="form-text text-muted">We'll never share your personal information
                            with anyone
                            else (Data Privacy Act of 2012)</small>
                    </div>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"
                            @click="showRequestModal = false">Close</button>
                        <!-- <button type="button" class="btn btn-primary">Save changes</button> -->
                    </div>
                </div>
            </div>
        </div>
    </div>

     <!-- Render Request Modal -->
     <div class="modal fade" id="renderrequestmodal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1"
        aria-labelledby="staticBackdropLabel" aria-hidden="true">
        <div class="modal-dialog modal-md modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="staticBackdropLabel">Request</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"
                        @click="showRenderModal = false"></button>
                </div>
                <div class="modal-body">
                    <StudentRequestModal v-if="showRenderModal" :feeData="fee"/>
                </div>
                <div class="modal-footer d-flex justify-content-between">
                    <div class="form-group">
                        <small id="emailHelp" class="form-text text-muted">We'll never share your personal information
                            with anyone
                            else (Data Privacy Act of 2012)</small>
                    </div>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"
                            @click="showRenderModal = false">Close</button>
                        <!-- <button type="button" class="btn btn-primary">Save changes</button> -->
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Scan ID Modal -->
    <div class="modal fade" id="scanqrmodal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1"
        aria-labelledby="staticBackdropLabel" aria-hidden="true">
        <div class="modal-dialog modal-md modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="staticBackdropLabel">QR Scanner</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"
                        @click="showQRScanner = false" id="hideqrscanner"></button>
                </div>
                <div class="modal-body neu-bg">
                     <SearchQR v-if="showQRScanner" @fetchData="getData" modeData="5"/>
                </div>
                <div class="modal-footer d-flex justify-content-between">
                    <div class="form-group">
                        <small id="emailHelp" class="form-text text-muted">We'll never share your personal information
                            with anyone
                            else (Data Privacy Act of 2012)</small>
                    </div>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"
                            @click="showQRScanner = false">Close</button>
                        <!-- <button type="button" class="btn btn-primary">Save changes</button> -->
                    </div>
                </div>
            </div>
        </div>
    </div>

</template>