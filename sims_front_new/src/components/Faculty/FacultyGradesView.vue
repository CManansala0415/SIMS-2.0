<script setup>
import { ref, onMounted, computed } from 'vue';
import Loader from '../snippets/loaders/Loading1.vue';
// import NeuLoader1 from '../snippets/loaders/NeuLoader1.vue';
import SkeletonTableLoader from '../snippets/loaders/SkeletonTableLoader.vue';
import SkeletonHeaderLoader from '../snippets/loaders/SkeletonHeaderLoader.vue';
import SkeletonCardLoader from '../snippets/loaders/SkeletonCardLoader.vue';
// import NeuLoader4 from '../snippets/loaders/NeuLoader4.vue';
import ExcelDownloaderGrades from '../snippets/modal/ExcelDownloaderGrades.vue';
// import TipForm from '../snippets/modal/TipForm.vue';
// import ApplicationForm from './ApplicationForm.vue';
import { getUserID } from "../../routes/user";
import { useRouter, useRoute } from 'vue-router';
import {
    getFacultyAssignment,
    getFacultyStudent,
    getFacultyStudentMilestone,
    getGradelvl,
    getProgram,
    getQuarter,
    getDegree,
    getProgramList,
    getSemester,
    getSection,
    getGradingSheetHeader,
    getGradingSheetGrade,
    addGradingSheet,
    addGradingGrade,
    getAcademicDefaults,
    getAcademicStatus,
    getCommandUpdate
} from "../Fetchers.js";


const assignment = ref([])
const assignmentCount = ref(0)
const preLoading = ref(true)
const userID = ref('')
const router = useRouter();
const showForm = ref(false)
const showExcelDownload = ref(false)
const groupedAssignmentSection = ref([])
const groupedAssignmentSubject = ref([])
const groupedAssignmentStudent = ref([])
const finalStudentList = ref([])
const studentSubjects = ref([])
const filterSubjectId = ref(0)
const filterLnid = ref(0)
const toBeDownloaded = ref([])
const gradingHeader = ref([])
const gradingGrades = ref([])
const filteringData = ref(false)
const savingData = ref(false)
const openTipModal = ref(false)
const lnid = ref('')
const switcher = ref(0)
const quarter = ref([])
const gradelvl = ref([])
const degree = ref([])
const course = ref([])
const dtype = ref([])
const semester = ref([])
const section = ref([])
const commands = ref([])
const booting = ref('')
const bootingCount = ref(0)
const activeGradingSheet = ref(false)


const emit = defineEmits(['fetchUser', 'doneLoading'])

const booter = async () => {

    // getGradelvl().then((results) => {
    //     gradelvl.value = results
    //     booting.value = 'Loading Grade Levels'
    //     bootingCount.value += 1
    // })

    // getProgram().then((results) => {
    //     degree.value = results
    //     booting.value = 'Loading Degrees'
    //     bootingCount.value += 1
    // })

    // getQuarter().then((results) => {
    //     quarter.value = results
    //     booting.value = 'Loading Quarters'
    //     bootingCount.value += 1
    // })

    getDegree().then((results) => {
        dtype.value = results
        booting.value = 'Loading Courses'
        bootingCount.value += 1
    })

    // getProgramList().then((results) => {
    //     course.value = results
    //     booting.value = 'Loading Courses'
    //     bootingCount.value += 1
    // })

    // getSemester().then((results) => {
    //     semester.value = results
    //     booting.value = 'Loading Semesters'
    //     bootingCount.value += 1
    // })

    // getSection().then((results) => {
    //     section.value = results
    //     booting.value = 'Loading Sections'
    //     bootingCount.value += 1
    // })

    getCommandUpdate().then((results) => {
        commands.value = results
        booting.value = 'Loading Settings'
        bootingCount.value += 1
        console.log(commands.value)
    })
    
    getAcademicDefaults().then((results) => {
        gradelvl.value = results.gradelvl
        degree.value = results.program
        quarter.value = results.quarter
        course.value = results.course
        semester.value = results.semester
        section.value = results.section
        booting.value = 'Loading Academic Information'
        bootingCount.value += 1
    })

    getAcademicStatus(1,'cs_07').then((results) => {
        results[0].sett_status == 1? activeGradingSheet.value = true: activeGradingSheet.value = false
    })

}

const accessData = ref([])
onMounted(async () => {

    getUserID().then(async (results1) => {
        userID.value = results1.account.data.id
        accessData.value = results1.access
        emit('fetchUser', results1)
        try {
            await booter().then(() => {
                booting.value = 'Loading assignments...'
                bootingCount.value += 1
                getFacultyAssignment(results1.employee.emp_id).then((results2) => {
                    assignment.value = results2.data
                    assignmentCount.value = results2.count

                    groupedAssignmentSection.value = Object.groupBy(assignment.value, assignments => assignments.lf_lnid);
                    groupedAssignmentSubject.value = Object.groupBy(assignment.value, assignments => assignments.lf_subjid);

                    // kunin mga name ng keys to belooped para makuha yung sections course and gradelvl 
                    let sectionkeys = Object.keys(groupedAssignmentSection.value)

                    sectionkeys.forEach((e) => {
                        let section = groupedAssignmentSection.value[e][0].ln_section
                        let course = groupedAssignmentSection.value[e][0].ln_course
                        let gradelvl = groupedAssignmentSection.value[e][0].ln_gradelvl

                        getFacultyStudentMilestone(section, gradelvl, course).then((results3) => {
                            groupedAssignmentStudent.value.push(results3.students)
                            studentSubjects.value.push(...results3.milestone)

                            // console.log(results3)
                            // console.log(groupedAssignmentStudent.value)
                            // console.log(studentSubjects.value)
                        })
                    })
                    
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




const filterSubject = () => {
    filteringData.value = true
    if (filterSubjectId.value && filterLnid.value) {
        finalStudentList.value = []
        let list = []
        let enrids = []
        let students = []


        // filter muna yung subjects na enrolled ni students
        studentSubjects.value.forEach((e, index) => {
            e.filter(f => {
                if (f.subj_id == filterSubjectId.value) {
                    enrids.push(f.enr_id)
                }
            })
        })

        // kunin lahat ng list ng students regardless anong section
        groupedAssignmentStudent.value.forEach((e, index1) => {
            e.forEach((f, index2) => {
                list.push(f.enr_id)
                students.push(f)
            })
        })

        // match students array vs subjects nila
        let exist = enrids.filter(element => list.includes(element));
        let students_filtration = []
        let section_filtration = []
        let gradelvl_filtration = []
        let program_filtration = []
        let course_filtration = []
        let grades_filtration = []

        // run yung correct matches then filter naten students masterlist then push if match yung enr_id
        exist.forEach((e) => {
            students.filter((f) => {
                if (f.enr_id == e) {
                    students_filtration.push(f)
                }
            })
        })


        //find lf_lnid para dun sa fetcher ng header ni grading sheet
        let sectionId = ''
        let programId = ''
        let gradelvlId = ''
        let courseId = ''
        let lflnid = ''


        groupedAssignmentSubject.value[filterSubjectId.value].filter(e => {
            if (e.lf_lnid === filterLnid.value) {
                sectionId = e.sec_id
                programId = e.ln_dtype
                gradelvlId = e.ln_gradelvl
                lflnid = e.lf_lnid
                courseId = e.ln_course 
            }
        });

        // console.log(groupedAssignmentSubject.value)


        // catch if walang laman list ng students para di mag error
        if (!sectionId && !lflnid) {
            students_filtration = []
        }

        gradingHeader.value = []
        getGradingSheetHeader(lflnid).then((results) => {
            gradingHeader.value = results

            if (Object.keys(gradingHeader.value).length) {
                getGradingSheetGrade(gradingHeader.value[0].grh_id, filterSubjectId.value).then((results) => {

                    gradingGrades.value = results

                    let y = []
                    students_filtration.forEach(e => {
                        let enrid = gradingGrades.value.findIndex(f => {
                            return e.enr_id === f.grs_enrid
                        });

                        let z = {
                            ...e,
                            ...gradingGrades.value[enrid]
                        }
                        y.push(z)
                    })

                    program_filtration = Object.groupBy(y, program => program.enr_program);
                    gradelvl_filtration = Object.groupBy(program_filtration[programId], gradelvl => gradelvl.enr_gradelvl);
                    section_filtration = Object.groupBy(gradelvl_filtration[gradelvlId], section => section.enr_section);
                    course_filtration = Object.groupBy(section_filtration[sectionId], course => course.enr_course);

                    let final_data = course_filtration
                    finalStudentList.value = final_data[courseId]

                    // section_filtration = Object.groupBy(y, section => section.enr_section); //old code
                    // finalStudentList.value = section_filtration[sectionId] //old code
                    filteringData.value = false

                })
            } else {

                //filter by lnid ang ginamit natin dahil para unique sya na di mag merge sa ibang section
                if (!Object.keys(students_filtration).length) {
                    finalStudentList.value = []
                    // alert('Records are Empty')
                    Swal.fire({
                        title: "Notice",
                        text: "Records are Empty",
                        icon: "question"
                    });
                } else {

                    // console.log(sectionId)
                    // console.log(programId)
                    // console.log(gradelvlId)

                    program_filtration = Object.groupBy(students_filtration, program => program.enr_program);
                    gradelvl_filtration = Object.groupBy(program_filtration[programId], gradelvl => gradelvl.enr_gradelvl);
                    section_filtration = Object.groupBy(gradelvl_filtration[gradelvlId], section => section.enr_section);
                    course_filtration = Object.groupBy(section_filtration[sectionId], course => course.enr_course);

                    let final_data = course_filtration
                    finalStudentList.value = final_data[courseId]
                    // section_filtration = Object.groupBy(students_filtration, section => section.enr_section); //old code
                    // finalStudentList.value = section_filtration[sectionId] // old code
                    // alert('Records Loaded Successfully')
                    Swal.fire({
                        title: "Notice",
                        text: "Records Loaded Successfully",
                        icon: "success"
                    });
                }
                filteringData.value = false

            }
        })




    } else {
        // alert('Please Select Subject and Section')
        Swal.fire({
            title: "Notice",
            text: "Please Select Subject and Section",
            icon: "question"
        }).then(()=>{
            filteringData.value = false
        });
    }

}

const downloadExcel = () => {
    showExcelDownload.value = !showExcelDownload.value
    toBeDownloaded.value = finalStudentList.value
}

const saveGrades = () => {
    savingData.value = true
    let x = finalStudentList.value.map((e) => {
        let prelims = document.getElementById('prelims' + e.enr_id).value
        let midterms = document.getElementById('midterms' + e.enr_id).value
        let prefinals = document.getElementById('prefinals' + e.enr_id).value
        let finals = document.getElementById('finals' + e.enr_id).value

        return {
            ...e,
            grade_prelims: prelims,
            grade_midterms: midterms,
            grade_prefinals: prefinals,
            grade_finals: finals,
            grs_headerid: gradingHeader.value[0].grh_id,
            grs_user: userID.value,
            grs_mode: e.grs_id ? 1 : 0,
            grs_subjid: filterSubjectId.value
        }
    })

    addGradingGrade(x).then((results) => {
        if(results.status == 200){
            Swal.fire({
                title: "Update Successful",
                text: "Changes applied, refreshing the page",
                icon: "success"
            }).then(()=>{
                location.reload()
            });
        }else{
           Swal.fire("Changes are not saved", "", "info");
        }
    })
}

const generateSheet = (type) => {
    let msg = ''
    let title = ''

    if(type == 2){
        title = 'Delete Record'
        msg = 'Are you sure you want to delete the grading sheet?'
    }else{
        title = 'Generate Record'
        msg = 'Are you sure you want to generate a grading sheet?'
    }
    // if (confirm("Are you sure you want to generate a grading sheet?") == true) {
    //     savingData.value = true
    //     //find lf_lnid para dun sa fetcher ng header ni grading sheet
    //     let indexer = groupedAssignmentSubject.value[filterSubjectId.value].findIndex(e => {
    //         return e.lf_lnid === filterLnid.value
    //     });

    //     let x = {
    //         grh_lnid: groupedAssignmentSubject.value[filterSubjectId.value][indexer].lf_lnid,
    //         grh_addedby: userID.value,
    //         grs_headerid: Object.keys(gradingHeader.value).length ? gradingHeader.value[0].grh_id : null
    //     }

    //     addGradingSheet(x, type).then((results) => {
    //         if (results.status == 200) {
    //             // alert('Update Successful')
    //             // location.reload()
    //             Swal.fire({
    //                 title: "Update Successful",
    //                 text: "Changes applied, refreshing the page",
    //                 icon: "success"
    //             }).then(()=>{
    //                 location.reload()
    //             });
    //         } else {
    //             // alert('Update Failed')
    //             // location.reload()
    //             Swal.fire({
    //                 title: "Update Failed",
    //                 text: "Unknown error occured, try again later",
    //                 icon: "error"
    //             }).then(()=>{
    //                 location.reload()
    //             });
    //         }
    //     })
    // } else {
    //     return false;
    // }

    Swal.fire({
        title: title,
        text: msg,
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
            savingData.value = true
            //find lf_lnid para dun sa fetcher ng header ni grading sheet
            let indexer = groupedAssignmentSubject.value[filterSubjectId.value].findIndex(e => {
                return e.lf_lnid === filterLnid.value
            });

            let x = {
                grh_lnid: groupedAssignmentSubject.value[filterSubjectId.value][indexer].lf_lnid,
                grh_addedby: userID.value,
                grs_headerid: Object.keys(gradingHeader.value).length ? gradingHeader.value[0].grh_id : null
            }
            addGradingSheet(x, type).then((results) => {
                if (results.status == 200) {
                    // alert('Update Successful')
                    // location.reload()
                    Swal.fire({
                        title: "Update Successful",
                        text: "Changes applied, refreshing the page",
                        icon: "success"
                    }).then(()=>{
                        Swal.close();
                        location.reload()
                    });
                } else {
                    // alert('Update Failed')
                    // location.reload()
                    Swal.fire({
                        title: "Update Failed",
                        text: "Unknown error occured, try again later",
                        icon: "error"
                    }).then(()=>{
                        Swal.close();
                        location.reload()
                    });
                }
            })
        }
    });
}


const subjectsFiltered = ref([])
const filterSubjectSelection = () => {
    subjectsFiltered.value = [];
    filterSubjectId.value = 0

    const group = Object.values(groupedAssignmentSubject.value).find(group =>
        group.some(item => item.lf_lnid == filterLnid.value)
    );

    if (group) {
        // filterSubjectId.value = group[0].subj_id;
        subjectsFiltered.value = group.filter(item => item.lf_lnid == filterLnid.value);

    }

}

const openTip = () => {
    openTipModal.value = !openTipModal.value
}

</script>
<template>
    <div>
        <div class="p-3 mb-4 border-bottom">
            <h5 class=" text-uppercase fw-bold">Grading Sheet</h5>
        </div>
    </div>
     <!-- <div v-if="preLoading">
        <NeuLoader1/>
    </div> -->

    <div class="">
        <div v-if="preLoading">
            <SkeletonHeaderLoader :elementcount="2"/>
            <SkeletonCardLoader :elementcount="3"/>
        </div>
        <div v-else v-if="!showForm" class="table-responsive border p-3 small-font">
            <div v-if="switcher == 0">
                <div class="row neu-card p-3 d-flex g-1">
                    <div class="col-md-12 col-lg-5">
                        <p>Course/Section</p>
                        <select class="neu-input neu-select" v-model="filterLnid" @change="filterSubjectSelection()">
                            <option value="0">
                                Select Class
                            </option>
                            <option v-for="(gps, index1, index2) in groupedAssignmentSection" :value="gps[0].lf_lnid">
                                {{ gps[0].prog_code }} ({{ gps[0].sec_name }} {{ gps[0].grad_name }} {{ gps[0].dtype_desc }}) 
                            </option>
                        </select>
                    </div>
                    <div class="col-md-12 col-lg-5">
                        <p>Subject</p>
                        <select class="neu-input neu-select" v-model="filterSubjectId">
                            <option value="0">
                                Select Subject
                            </option>
                            <option v-for="(gpa, indexer) in subjectsFiltered" :value="gpa.subj_id">
                                {{ gpa.subj_name }} {{ gpa.subj_code }}
                            </option>
                        </select>
                    </div>
                    <div class="col-md-12 col-lg-2 d-flex flex-column align-items-center justify-content-center">
                        <p>Action</p>
                        <button :disabled="filteringData || savingData ? true : false" @click="filterSubject()"
                            tabindex="-1" type="button" class="neu-btn-sm neu-white">
                            <font-awesome-icon icon="fa-solid fa-eye"  /> Open Grading Sheet
                        </button>
                         <!-- <button :disabled="filteringData || savingData ? true : false" @click="openTip()"
                            tabindex="-1" type="button" class="btn btn-sm btn-secondary w-100">
                            <i class="mr-2 fa-solid fa-question"></i>Open Help Tips
                        </button> -->
                    </div>
                </div>
            </div>
            <div class="neu-card table-responsive border p-3 small-font mt-3" style="text-transform:uppercase">
                <table v-if="!preLoading && switcher == 0" class="neu-table-flat">
                    <thead>
                        <tr>
                            <th style="color:#555555">Student ID</th>
                            <th style="color:#555555">Student Type</th>
                            <th style="color:#555555">Last Name</th>
                            <th style="color:#555555">First Name</th>
                            <th style="color:#555555">Middle Name</th>
                            <th style="color:#555555">Suffix Name</th>
                            <th style="color:#555555">Preliminary</th>
                            <th style="color:#555555">Midterms</th>
                            <th style="color:#555555">Pre-finals</th>
                            <th style="color:#555555">Finals</th> 
                            <!-- <th class="text-xs bg-light-gray p-3">No.</th> -->
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-if="(!preLoading && Object.keys(finalStudentList).length) && (!filteringData)"
                            v-for="(app, index) in finalStudentList">
                            <td class="align-middle p-3">
                                {{ app.grad_dtypeid == 2 ? app.ident_identification : app.enr_lrn }}
                            </td>
                            <td class="align-middle p-3">
                                {{ app.grad_dtypeid == 2 ? 'College' : 'SHS' }}
                            </td>
                            <td class="align-middle p-3">
                                {{ app.per_lastname ? app.per_lastname : '' }}
                            </td>
                            <td class="align-middle p-3">
                                {{ app.per_firstname ? app.per_firstname : '' }}
                            </td>
                            <td class="align-middle p-3">
                                {{ app.per_middlename ? app.per_middlename : 'N/A' }}
                            </td>
                            <td class="align-middle p-3">
                                {{ app.per_suffixname ? app.per_suffixname : 'N/A' }}
                            </td>
                            <td class="align-middle p-3">
                                <input v-if="
                                    (commands[7].sett_status == 1) &&
                                    (
                                        (
                                                app.grad_id == commands[7].sett_gradelvl &&
                                                app.grad_dtypeid == commands[7].sett_program &&
                                                app.prog_id == commands[7].sett_course
                                        )||
                                        (
                                                app.grad_id == commands[7].sett_gradelvl &&
                                                app.grad_dtypeid == commands[7].sett_program &&
                                                commands[7].sett_course == 0
                                        )||
                                        (
                                                app.grad_id == commands[7].sett_gradelvl &&
                                                commands[7].sett_program == 0 &&
                                                app.prog_id == commands[7].sett_course
                                        )||
                                        (
                                                commands[7].sett_gradelvl == 0 &&
                                                app.grad_dtypeid == commands[7].sett_program &&
                                                app.prog_id == commands[7].sett_course
                                        )||

                                        (
                                                app.grad_id == commands[7].sett_gradelvl &&
                                                commands[7].sett_program == 0 &&
                                                commands[7].sett_course == 0
                                        )||
                                        (
                                                commands[7].sett_gradelvl == 0 &&
                                                app.grad_dtypeid == commands[7].sett_program &&
                                                commands[7].sett_course == 0
                                        )||
                                        (
                                                commands[7].sett_gradelvl == 0 &&
                                                commands[7].sett_program == 0 &&
                                                app.prog_id == commands[7].sett_course
                                        )||


                                        (
                                                commands[7].sett_gradelvl == 0 &&
                                                commands[7].sett_program == 0 &&
                                                commands[7].sett_course == 0
                                        )
                                    )                                
                                    " 

                                    type="number" :id="'prelims' + app.enr_id" min="60" max="100" required
                                    :value="app.grs_prelims ? app.grs_prelims : 60"
                                    oninput="this.value = Math.abs(this.value)"
                                    @focusout="
                                        e => {
                                            let v = Number(e.target.value);
                                            if (v < 60) v = 60;
                                            if (v > 100) v = 100;
                                            e.target.value = v;
                                            app.grs_prelims = v;
                                        }
                                    "
                                    class="border border-gray-300 rounded-md px-3 py-1 w-full text-xs" />
                                <input v-else type="number" :id="'prelims' + app.enr_id" min="60" max="100" disabled
                                    :value="app.grs_prelims ? app.grs_prelims : 60"
                                    oninput="this.value = Math.abs(this.value)"
                                    class="border border-gray-300 rounded-md px-3 py-1 w-full text-xs bg-light-gray" />
                            </td>
                            <td class="align-middle p-3">
                                <input v-if="
                                    (commands[8].sett_status == 1) &&
                                    (
                                        (
                                                app.grad_id == commands[8].sett_gradelvl &&
                                                app.grad_dtypeid == commands[8].sett_program &&
                                                app.prog_id == commands[8].sett_course
                                        )||
                                        (
                                                app.grad_id == commands[8].sett_gradelvl &&
                                                app.grad_dtypeid == commands[8].sett_program &&
                                                commands[8].sett_course == 0
                                        )||
                                        (
                                                app.grad_id == commands[8].sett_gradelvl &&
                                                commands[8].sett_program == 0 &&
                                                app.prog_id == commands[8].sett_course
                                        )||
                                        (
                                                commands[8].sett_gradelvl == 0 &&
                                                app.grad_dtypeid == commands[8].sett_program &&
                                                app.prog_id == commands[8].sett_course
                                        )||

                                        (
                                                app.grad_id == commands[8].sett_gradelvl &&
                                                commands[8].sett_program == 0 &&
                                                commands[8].sett_course == 0
                                        )||
                                        (
                                                commands[8].sett_gradelvl == 0 &&
                                                app.grad_dtypeid == commands[8].sett_program &&
                                                commands[8].sett_course == 0
                                        )||
                                        (
                                                commands[8].sett_gradelvl == 0 &&
                                                commands[8].sett_program == 0 &&
                                                app.prog_id == commands[8].sett_course
                                        )||


                                        (
                                                commands[8].sett_gradelvl == 0 &&
                                                commands[8].sett_program == 0 &&
                                                commands[8].sett_course == 0
                                        )
                                    )                                
                                    " 

                                    type="number" :id="'midterms' + app.enr_id" min="60" max="100" required
                                    :value="app.grs_midterms ? app.grs_midterms : 60"
                                    oninput="this.value = Math.abs(this.value)"
                                    @focusout="
                                        e => {
                                            let v = Number(e.target.value);
                                            if (v < 60) v = 60;
                                            if (v > 100) v = 100;
                                            e.target.value = v;
                                            app.grs_midterms = v;
                                        }
                                    "
                                    class="border border-gray-300 rounded-md px-3 py-1 w-full text-xs" />
                                <input v-else type="number" :id="'midterms' + app.enr_id" min="60" max="100" disabled
                                    :value="app.grs_midterms ? app.grs_midterms : 60"
                                    oninput="this.value = Math.abs(this.value)"
                                    class="border border-gray-300 rounded-md px-3 py-1 w-full text-xs bg-light-gray" />
                            </td>
                            <td class="align-middle p-3">
                                <input v-if="
                                    (commands[9].sett_status == 1) &&
                                    (
                                        (
                                                app.grad_id == commands[9].sett_gradelvl &&
                                                app.grad_dtypeid == commands[9].sett_program &&
                                                app.prog_id == commands[9].sett_course
                                        )||
                                        (
                                                app.grad_id == commands[9].sett_gradelvl &&
                                                app.grad_dtypeid == commands[9].sett_program &&
                                                commands[9].sett_course == 0
                                        )||
                                        (
                                                app.grad_id == commands[9].sett_gradelvl &&
                                                commands[9].sett_program == 0 &&
                                                app.prog_id == commands[9].sett_course
                                        )||
                                        (
                                                commands[9].sett_gradelvl == 0 &&
                                                app.grad_dtypeid == commands[9].sett_program &&
                                                app.prog_id == commands[9].sett_course
                                        )||

                                        (
                                                app.grad_id == commands[9].sett_gradelvl &&
                                                commands[9].sett_program == 0 &&
                                                commands[9].sett_course == 0
                                        )||
                                        (
                                                commands[9].sett_gradelvl == 0 &&
                                                app.grad_dtypeid == commands[9].sett_program &&
                                                commands[9].sett_course == 0
                                        )||
                                        (
                                                commands[9].sett_gradelvl == 0 &&
                                                commands[9].sett_program == 0 &&
                                                app.prog_id == commands[9].sett_course
                                        )||


                                        (
                                                commands[9].sett_gradelvl == 0 &&
                                                commands[9].sett_program == 0 &&
                                                commands[9].sett_course == 0
                                        )
                                    )      
                                " 
                                    type="number" :id="'prefinals' + app.enr_id" min="60" max="100" required
                                    :value="app.grs_prefinals ? app.grs_prefinals : 60"
                                    oninput="this.value = Math.abs(this.value)"
                                    @focusout="
                                        e => {
                                            let v = Number(e.target.value);
                                            if (v < 60) v = 60;
                                            if (v > 100) v = 100;
                                            e.target.value = v;
                                            app.grs_prefinals = v;
                                        }
                                    "
                                    class="border border-gray-300 rounded-md px-3 py-1 w-full text-xs" />
                                <input v-else type="number" :id="'prefinals' + app.enr_id" min="60" max="100" disabled
                                    :value="app.grs_prefinals ? app.grs_prefinals : 60"
                                    oninput="this.value = Math.abs(this.value)"
                                    class="border border-gray-300 rounded-md px-3 py-1 w-full text-xs bg-light-gray" />
                            </td>
                            <td class="align-middle p-3">
                                <input v-if="
                                    (commands[10].sett_status == 1) &&
                                    (
                                        (
                                                app.grad_id == commands[10].sett_gradelvl &&
                                                app.grad_dtypeid == commands[10].sett_program &&
                                                app.prog_id == commands[10].sett_course
                                        )||
                                        (
                                                app.grad_id == commands[10].sett_gradelvl &&
                                                app.grad_dtypeid == commands[10].sett_program &&
                                                commands[10].sett_course == 0
                                        )||
                                        (
                                                app.grad_id == commands[10].sett_gradelvl &&
                                                commands[10].sett_program == 0 &&
                                                app.prog_id == commands[10].sett_course
                                        )||
                                        (
                                                commands[10].sett_gradelvl == 0 &&
                                                app.grad_dtypeid == commands[10].sett_program &&
                                                app.prog_id == commands[10].sett_course
                                        )||

                                        (
                                                app.grad_id == commands[10].sett_gradelvl &&
                                                commands[10].sett_program == 0 &&
                                                commands[10].sett_course == 0
                                        )||
                                        (
                                                commands[10].sett_gradelvl == 0 &&
                                                app.grad_dtypeid == commands[10].sett_program &&
                                                commands[10].sett_course == 0
                                        )||
                                        (
                                                commands[10].sett_gradelvl == 0 &&
                                                commands[10].sett_program == 0 &&
                                                app.prog_id == commands[10].sett_course
                                        )||


                                        (
                                                commands[10].sett_gradelvl == 0 &&
                                                commands[10].sett_program == 0 &&
                                                commands[10].sett_course == 0
                                        )
                                    )      
                                " 
                                    type="number" :id="'finals' + app.enr_id" min="60" max="100" required
                                    :value="app.grs_finals ? app.grs_finals : 60"
                                    oninput="this.value = Math.abs(this.value)"
                                    @focusout="
                                        e => {
                                            let v = Number(e.target.value);
                                            if (v < 60) v = 60;
                                            if (v > 100) v = 100;
                                            e.target.value = v;
                                            app.grs_finals = v;
                                        }
                                    "
                                    class="border border-gray-300 rounded-md px-3 py-1 w-full text-xs" />

                                <input v-else type="number" :id="'finals' + app.enr_id" min="60" max="100" disabled
                                    :value="app.grs_finals ? app.grs_finals : 60"
                                    oninput="this.value = Math.abs(this.value)"
                                    class="border border-gray-300 rounded-md px-3 py-1 w-full text-xs" />
                            </td>

                        </tr>
                        <tr v-if="(!preLoading && !Object.keys(finalStudentList).length) && (!filteringData)">
                            <td class="p-3 text-center border border-mid-gray" colspan="10">
                                No Grading Sheet Found
                            </td>
                        </tr>
                        <!-- <tr v-if="(!Object.keys(finalStudentList).length) && (filteringData)">
                            <td class="p-3 text-center border border-mid-gray" colspan="10">
                                Loading Please Wait...
                            </td>
                        </tr> -->
                        <tr v-if="(!Object.keys(finalStudentList).length) && (filteringData)"  v-for="a in 5">
                            <SkeletonTableLoader :tdcount="10" />
                        </tr>
                        <tr>
                            <td colspan="10">
                                <div class="text-end" v-if="!preLoading">
                                    <span>showing total of <span class="font-semibold">({{ Object.keys(finalStudentList).length
                                        }})</span> items</span>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                    
                </table>
            </div>
            <div v-if="!preLoading && Object.keys(finalStudentList).length" class="w-100 mt-2">
                <div class="d-flex shadow rounded-3 border w-100 justify-content-between p-3 gap-2">
                    <div class="w-75 align-content-center text-md-start">
                        <span class="fw-bold text-primary">Note: </span><span class="italic">Once
                            grading sheet is generated, it is linked to all records above.
                            Once deleted, all the grades encoded above will be deleted too.
                        </span>
                    </div>
                    <div class="w-50 d-flex border justify-content-center align-content-center p-3 gap-2">
                        <button v-if="!Object.keys(gradingHeader).length && commands[10].sett_status == 1"
                            :disabled="savingData || filteringData ? true : false" @click="generateSheet(1)" type="button"
                            class="neu-btn neu-blue p-2">
                            <font-awesome-icon icon="fa-solid fa-bolt"/> Generate
                        </button>
                        <button v-else :disabled="savingData || filteringData ? true : false" @click="generateSheet(2)" v-show="commands[10].sett_status == 1"
                            type="button" class="neu-btn neu-red p-2">
                            <font-awesome-icon icon="fa-solid fa-trash"/> Delete
                        </button>
                        <button v-if="Object.keys(gradingHeader).length && commands[10].sett_status == 1"
                            :disabled="savingData || filteringData ? true : false" @click="saveGrades()" type="button"
                            class="neu-btn neu-purple p-2">
                            <font-awesome-icon icon="fa-solid fa-floppy-disk"/>Save
                        </button>
                        <button :disabled="savingData || filteringData ? true : false" @click="downloadExcel()"
                            type="button" class="neu-btn neu-green p-2"
                            data-bs-toggle="modal" data-bs-target="#downloadgradesmodal">
                            <font-awesome-icon icon="fa-solid fa-file-excel"/> Download
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Edit Medical Modal -->
    <div class="modal fade" id="downloadgradesmodal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1"
        aria-labelledby="staticBackdropLabel" >
        <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="staticBackdropLabel">Students</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"
                        @click="showExcelDownload = false"></button>
                </div>
                <div class="modal-body neu-bg">
                    <div class="d-flex flex-wrap flex-column">
                        <p class="text-success fw-bold">Generated Grading Sheet</p>
                        <!-- <p class=" fst-italic border p-3 rounded-3 bg-secondary-subtle small-font"><span
                                class="fw-bold">Note:
                            </span><span class="italic">Students handled for this section is listed below.
                                If the student does not included to the list provided by the official masterlist of the registrar,
                                verify the student enrollment to the registrar's office.
                            </span></p> -->
                    </div>
                    <div class="neu-card table-responsive border p-3 small-font">
                        <ExcelDownloaderGrades :gradingsheetdata="toBeDownloaded"/>
                    </div>
                </div>
                <div class="modal-footer d-flex justify-content-between">
                    <div class="form-group">
                        <small id="emailHelp" class="form-text text-muted">We'll never share your personal information
                            with anyone
                            else (Data Privacy Act of 2012)</small>
                    </div>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"
                            @click="showExcelDownload = false">Close</button>
                        <!-- <button type="button" class="btn btn-primary">Save changes</button> -->
                    </div>
                </div>
            </div>
        </div>
    </div>

</template>