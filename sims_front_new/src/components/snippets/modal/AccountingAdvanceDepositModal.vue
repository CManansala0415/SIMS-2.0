<script setup>
import { ref, onMounted, computed } from 'vue';
import { getUserID } from "../../../routes/user.js";
import {
    getAdvanceDeposit,
    editAdvanceDeposit
} from "../../Fetchers.js";
import {
    formatDateTime,
    pesoConverter,
} from "../../Generators.js";

import NeuLoader2 from '../loaders/NeuLoader2.vue';

const props = defineProps({
    personIdData: {
    },
    userIdData: {
    },
})
const personId = computed(() => {
    return props.personIdData
});
const userId = computed(() => {
    return props.userIdData
});

const advanceDeposit = ref([])
const addAdvDep = ref(0)
const savingAdvDep = ref(false)
const preLoading = ref(true)

onMounted(() => {
    getAdvanceDeposit().then((data) => {
        advanceDeposit.value = data;
        preLoading.value = false
    });
});

const saveAdvanceDeposit = (mode, id) => {
    // 1 add 2 edit 3 delete
    if(addAdvDep.value <=0 && mode != 3){
        preLoading.value = true
        Swal.fire({
            title: "Empty Values",
            text: "Please enter amount that is greater than 0",
            icon: "warning"
        }).then(() => {
            getAdvanceDeposit().then((e) => {
                advanceDeposit.value = e
                preLoading.value = false
            })
        });
    }else{
        let x = {
            depadv_personid: personId.value,
            depadv_enrid: null,
            depadv_acsid: null,
            depadv_amount: addAdvDep.value,
            depadv_user: userId.value,
            depadv_mode: mode,
            depadv_id: id ? id : null
        }

        Swal.fire({
            title: "Advance Deposit Confirmation",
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

                editAdvanceDeposit(x).then((res) => {
                    if (res.status == 200) {
                        Swal.fire({
                            title: "Update Successful",
                            text: "Changes applied, refreshing the page",
                            icon: "success"
                        }).then(() => {
                            getAdvanceDeposit().then((e) => {
                                Swal.close();
                                addAdvDep.value = 0
                                advanceDeposit.value = e
                                savingAdvDep.value = false
                            })
                        });


                    } else {
                        Swal.fire({
                            title: "Update Failed",
                            text: "Unknown error occured, try again later",
                            icon: "error"
                        }).then(() => {
                            Swal.close();
                            getAdvanceDeposit().then((e) => {
                                Swal.close();
                                addAdvDep.value = 0
                                advanceDeposit.value = e
                                savingAdvDep.value = false
                            })
                        });
                    }
                })
            }
        })
    }
}

</script>
<template>
    <div class="small-font">

        <!-- ADD DEPOSIT -->
        <div class="neu-card p-3 mb-3" v-if="!preLoading && !savingAdvDep">

            <div class="d-flex justify-content-center align-items-center mb-3">
                <div>
                    <h5 class="mb-1 fw-bold">Advance / Deposit</h5>
                    <small class="text-muted">
                        Funds deposited by the student that can be applied to future payments.
                    </small>
                </div>

                <!-- <div class="text-end">
                    <small class="text-muted">Available Balance</small>
                    <h4 class="fw-bold text-success mb-0">
                        {{pesoConverter(
                            advanceDeposit
                                .filter(e => e.status == 'ACTIVE')
                                .reduce((t, e) => t + Number(e.depadv_amount), 0)
                        )}}
                    </h4>
                </div> -->
            </div>

            <div class="d-flex gap-2">
                <input class="neu-input flex-grow-1" v-model="addAdvDep" placeholder="Enter deposit amount..."
                    type="number" step="0.01" min="0" oninput="this.value = Math.abs(this.value)">

                <button class="neu-btn neu-blue px-4 w-50" @click="saveAdvanceDeposit(1)">
                    <font-awesome-icon icon="fa-solid fa-plus" />
                    Add Deposit
                </button>
            </div>

        </div>
        

        <!-- HISTORY -->

        <div v-if="!savingAdvDep" class="d-flex flex-column gap-3">

            <div v-for="c in advanceDeposit" :key="c.depadv_id" class="neu-card p-3" v-if="advanceDeposit.length != 0 && !preLoading">

                <div class="d-flex justify-content-around align-items-center">
                    <div class="w-50 text-start d-flex align-items-center">
                        <h4 class="fw-bold text-success m-0">
                            {{ pesoConverter(c.depadv_amount) }}
                        </h4>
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
                    <div class="w-25 d-flex align-items-center">
                        <button class="neu-btn-sm neu-red" title="Delete Deposit"
                            @click="saveAdvanceDeposit(3, c.depadv_id)">
                            <font-awesome-icon icon="fa-solid fa-trash" />
                        </button>
                    </div>
                </div>
            </div>

            <div v-if="advanceDeposit.length == 0 && !preLoading" class="neu-card text-center py-5 text-muted">
                <font-awesome-icon icon="fa-solid fa-wallet" class="fs-1 mb-3" />
                <br>
                No advance deposits have been recorded.
            </div>

            <div v-if="advanceDeposit.length == 0 && preLoading" class="py-5 d-flex justify-content-center">
                <NeuLoader2 />
            </div>

        </div>

        <div v-else class="py-5 d-flex justify-content-center">
            <NeuLoader2 />
        </div>

    </div>
</template>