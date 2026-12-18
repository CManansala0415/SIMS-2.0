<script setup>
import { ref, onMounted, computed } from 'vue';
import {
    getStudent,
    getQuarter,
    getProgram,
    getGradelvl,
    getProgramList,
    uploadProfile,
    uploadLinkProfile,
    uploadSignature,
    uploadLinkSignature,
    getStudentByCourse,
    getCurriculumStudent,
    getSection,
    getTaggedSubject,
    deleteEnrollment,
    getSubject,
    getAccountsDetails,
    getStudentFiltering,
    getAcademicDefaults,
    getPaymentDetails,
    getTotalEnrollees
} from "../Fetchers.js"; 
// import NeuLoader1 from '../snippets/loaders/NeuLoader1.vue';
import NeuLoader4 from '../snippets/loaders/NeuLoader4.vue';
import SkeletonTableLoader from '../snippets/loaders/SkeletonTableLoader.vue';
import SkeletonHeaderLoader from '../snippets/loaders/SkeletonHeaderLoader.vue';
import SkeletonCardLoader from '../snippets/loaders/SkeletonCardLoader.vue';
// import PrintForm from '../snippets/modal/PrintForms.vue';
import Taggings from '../snippets/modal/EnrollmentTagging.vue';
import { getUserID } from "../../routes/user.js";
import EnrollmentListFIlterModal from '../snippets/modal/EnrollmentListFIlterModal.vue';
import EnrollmentPrintModal from '../snippets/modal/EnrollmentPrintModal.vue';
import ApplicationPrintIdModal from '../snippets/modal/ApplicationPrintIdModal.vue';
import SearchQR from '../snippets/tech/SearchQR.vue';
import EnrollmentReceiptModal from '../snippets/modal/EnrollmentReceiptModal.vue';
import EnrollmentClearanceModal from '../snippets/modal/EnrollmentClearanceModal.vue';

const preLoading = ref(true)
const totalEnrollees = ref([])
const student = ref([])
const quarter = ref([])
const gradelvl = ref([])
const program = ref([])
const degree = ref([])
const course = ref([])
const curriculum = ref([])
const section = ref([])
const subject = ref([])
const accounts = ref([])
const taggedSubject = ref([])
const booting = ref('')
const bootingCount = ref(0)
const showTaggingModal = ref(false)
const showFilterModal = ref(false)
const showPrintID = ref(false)
const showFormData = ref([])
const activeForm = ref(1)
const limit = ref(10)
const offset = ref(0)
const studentCount = ref(0)
const searchValue = ref([])
const searchFname = ref('')
const searchMname = ref('')
const searchLname = ref('')
const showLinkProfile = ref(false)
const showClearance = ref(false)
const showLinkSignature = ref(false)
const linkId = ref('')
const holdSubmit = ref(false)
const image = ref('')
const userID = ref('')
const showPrintModal = ref('')
const printType = ref('')
const emit = defineEmits(['fetchUser', 'doneLoading'])
const accessData = ref([])
const paymentDetails = ref([])
const inQueue = ref([])
const overallEnrollees = ref(0)

// const booter = async () => {
//     getAcademicDefaults().then((results) => {
//         // console.log(results)
//         gradelvl.value = results.gradelvl
//         quarter.value = results.quarter
//         course.value = results.course
//         section.value = results.section
//         program.value = results.program
//         degree.value = results.degree
//         subject.value = results.subject
//         booting.value = 'Loading Academic Information'
//         bootingCount.value += 1
//     })

//     // getProgram().then((results) => {
//     //     program.value = results
//     //     booting.value = 'Loading Program...'
//     //     bootingCount.value += 1
//     // })
//     // getProgramList().then((results) => {
//     //     course.value = results
//     //     booting.value = 'Loading Courses...'
//     //     bootingCount.value += 1
//     // })
//     getGradelvl().then((results) => {
//         gradelvl.value = results
//         booting.value = 'Loading Levels...'
//         bootingCount.value += 1
//     })
//     // getQuarter().then((results) => {
//     //     quarter.value = results
//     //     booting.value = 'Loading Quarters...'
//     //     bootingCount.value += 1
//     // })
//     // getSection().then((results) => {
//     //     section.value = results
//     //     booting.value = 'Loading Sections...'
//     //     bootingCount.value += 1
//     // })
//     // getSubject().then((results) => {
//     //     subject.value = results
//     //     booting.value = 'Loading Sections...'
//     //     bootingCount.value += 1
//     // })
//     getTaggedSubject().then((results) => {
//         taggedSubject.value = results
//         booting.value = 'Loading Subjects...'
//         bootingCount.value += 1
//     })
//     getAccountsDetails().then((results) => {
//         accounts.value = results
//         booting.value = 'Loading Accounts...'
//         bootingCount.value += 1
//     })
//     getPaymentDetails(0, 1).then((results) => {
//         paymentDetails.value = results.data
//     })
//     // getUserID().then((results) => {
//     //     userID.value = results.account.data.id
//     //     emit('fetchUser', results)
//     //     booting.value = 'Loading Users...'
//     //     bootingCount.value += 1
//     // })
//     getTotalEnrollees().then((results) => {
//         totalEnrollees.value = results
//         booting.value = 'Loading Enrollees...'
//         bootingCount.value += 1
        
//         totalEnrollees.value.forEach((e) => {
//             overallEnrollees.value += e.total_enrollees
//         })
//     })
// }


// onMounted(async () => {
//     // window.stop()
//     getUserID().then(async (results) => {
//         userID.value = results.account.data.id
//         accessData.value = results.access
//         emit('fetchUser', results)
//         try {
//             await booter().then((results) => {
//                 booting.value = 'Loading Students...'
//                 bootingCount.value += 1
//                 getStudentFiltering(limit.value, offset.value, searchFname.value, searchMname.value, searchLname.value, paramsProgram.value, paramsGradelvl.value, paramsCourse.value, 1).then((results) => {
//                     student.value = results.data
//                     studentCount.value = results.count

//                     let x = student.value.map((e) => {

//                         let y = accounts.value.findIndex((f) => {
//                             return f.acs_enrid === e.enr_id && f.acs_status == 1
//                         })


//                         // get first latest account
//                         let acsid = accounts.value
//                             .filter(f => f.acs_enrid === e.enr_id && f.acs_status == 1)
//                             .map(f => ({
//                                 acs_id: f.acs_id,
//                                 acs_status: f.acs_status

//                             }))

//                         //filter payments by latest account id
//                         let filterpayments = paymentDetails.value.filter((f) => {
//                             return f.acy_accid === acsid[0].acs_id
//                         })

//                         // if may laman si filterpayments means nakapag bayad nasya ng dp
//                         let paid = false
//                         if (Object.keys(filterpayments).length) {
//                             paid = true
//                         }

//                         // stud.per_profile ? 'http://sims.clcst.edu.local:8000/storage/profiles/' + stud.per_profile : '/img/man.png'

//                         let z = ''
//                         if (e.per_profile) {
//                             z = 'http://sims.clcst.edu.local:8000/storage/profiles/' + e.per_profile
//                         } else {
//                             if (e.per_gender == 2) {
//                                 z = '/img/woman.png'
//                             } else {
//                                 z = '/img/man.png'
//                             }
//                         }

//                         return {
//                             ...e,
//                             profile_picture: z,
//                             is_paid: paid,
//                             ...accounts.value[y],
//                         }

//                     })

//                     student.value = x
//                     // getNoPrint(student.value)

//                     preLoading.value = false
//                     emit('doneLoading', false)
//                 })
//             })

//         } catch (err) {
//             // preLoading.value = false
//             // alert('error loading the list default components')
//             Swal.fire({
//                 icon: "error",
//                 title: "Oops...",
//                 text: "Something went wrong!",
//                 footer: '<a href="#" disabled>Have you checked your internet connection?</a>'
//             }).then(() => {
//                 preLoading.value = false
//                 emit('doneLoading', false)
//             });
//         }
//     }).catch((err) => {
//         // alert('Unauthorized Session, Please Log In')
//         // Swal.fire({
//         //     icon: "error",
//         //     title: "Oops...",
//         //     text: "Session expired, log in again",
//         // }).then(() => {
//         //     router.push("/");
//         //     window.stop()
//         // });
//     })
// })

const booter = async () => {

    const [
        academic,
        gradeLevels,
        tagged,
        accountsData,
        payments,
        enrollees
    ] = await Promise.all([
        getAcademicDefaults(),
        getGradelvl(),
        getTaggedSubject(),
        getAccountsDetails(),
        getPaymentDetails(0, 1),
        getTotalEnrollees()
    ]);

    // Academic data
    gradelvl.value = gradeLevels;

    quarter.value = academic.quarter;
    course.value = academic.course;
    section.value = academic.section;
    program.value = academic.program;
    degree.value = academic.degree;
    subject.value = academic.subject;

    // Other data
    taggedSubject.value = tagged;
    accounts.value = accountsData;
    paymentDetails.value = payments.data;
    totalEnrollees.value = enrollees;
    overallEnrollees.value = enrollees.reduce(
        (total, item) => total + item.total_enrollees,
        0
    );
    bootingCount.value += 6;
};



const loadStudents = async () => {

    booting.value = 'Loading Students...';
    bootingCount.value++;

    const results = await getStudentFiltering(
        limit.value,
        offset.value,
        searchFname.value,
        searchMname.value,
        searchLname.value,
        paramsProgram.value,
        paramsGradelvl.value,
        paramsCourse.value,
        1
    );

    studentCount.value = results.count;
    // Create fast lookup tables
    const accountMap = new Map();
    accounts.value.forEach(account => {
        if (
            account.acs_status == 1 &&
            !accountMap.has(account.acs_enrid)
        ) {
            accountMap.set(
                account.acs_enrid,
                account
            );
        }
    });

    const paymentSet = new Set(
        paymentDetails.value.map(
            payment => payment.acy_accid
        )
    );

    student.value = results.data.map(student => {
        const account = accountMap.get(student.enr_id);
        let profilePicture;
        if(student.per_profile){

            profilePicture =
                'http://sims.clcst.edu.local:8000/storage/profiles/'
                + student.per_profile;

        }
        else {

            profilePicture =
                student.per_gender == 2
                ? '/img/woman.png'
                : '/img/man.png';

        }

        return {
            ...student,

            profile_picture: profilePicture,

            is_paid: account
                ? paymentSet.has(account.acs_id)
                : false,

            ...(account ?? {})
        };

    });

    preLoading.value = false;
    emit('doneLoading', false);
};


onMounted(async () => {

    try {
        const results = await getUserID();
        userID.value = results.account.data.id;
        accessData.value = results.access;
        emit('fetchUser', results);

        await booter();
        await loadStudents();
    }
    catch(error){
        console.error(error);
        Swal.fire({
            icon: "error",
            title: "Oops...",
            text: "Something went wrong!",
            footer: '<a href="#" disabled>Have you checked your internet connection?</a>'
        });
        preLoading.value = false;
        emit('doneLoading', false);
    }
});


const paginate = (mode) => {
    searchFname.value = searchFname.value.trim()
    searchMname.value = searchMname.value.trim()
    searchLname.value = searchLname.value.trim()

    switch (mode) {
        case 'prev':
            if (offset.value <= 0) {
                offset.value = 0
            } else {
                student.value = []
                offset.value -= 10
                studentCount.value = 0
                
                
                getStudentFiltering(limit.value, offset.value, searchFname.value, searchMname.value, searchLname.value, paramsProgram.value, paramsGradelvl.value, paramsCourse.value, 1).then((results) => {
                    student.value = results.data
                    studentCount.value = results.count

                    let x = student.value.map((e) => {

                        let y = accounts.value.findIndex((f) => {
                            return f.acs_enrid === e.enr_id && f.acs_status == 1
                        })


                        // get first latest account
                        let acsid = accounts.value
                            .filter(f => f.acs_enrid === e.enr_id && f.acs_status == 1)
                            .map(f => ({
                                acs_id: f.acs_id,
                                acs_status: f.acs_status

                            }))

                        //filter payments by latest account id
                        let filterpayments = paymentDetails.value.filter((f) => {
                            return f.acy_accid === acsid[0].acs_id
                        })

                        // if may laman si filterpayments means nakapag bayad nasya ng dp
                        let paid = false
                        if (Object.keys(filterpayments).length) {
                            paid = true
                        }

                        // stud.per_profile ? 'http://sims.clcst.edu.local:8000/storage/profiles/' + stud.per_profile : '/img/man.png'

                        let z = ''
                        if (e.per_profile) {
                            z = 'http://sims.clcst.edu.local:8000/storage/profiles/' + e.per_profile
                        } else {
                            if (e.per_gender == 2) {
                                z = '/img/woman.png'
                            } else {
                                z = '/img/man.png'
                            }
                        }

                        return {
                            ...e,
                            profile_picture: z,
                            is_paid: paid,
                            ...accounts.value[y],
                        }

                    })

                    student.value = x
                    preLoading.value = false
                })
            }
            break;
        case 'next':

            if (offset.value >= studentCount.value) {
                offset.value = studentCount.value
            } else {
                student.value = []
                offset.value += 10
                studentCount.value = 0
                getStudentFiltering(limit.value, offset.value, searchFname.value, searchMname.value, searchLname.value, paramsProgram.value, paramsGradelvl.value, paramsCourse.value, 1).then((results) => {
                    student.value = results.data
                    studentCount.value = results.count

                    let x = student.value.map((e) => {

                        let y = accounts.value.findIndex((f) => {
                            return f.acs_enrid === e.enr_id && f.acs_status == 1
                        })


                        // get first latest account
                        let acsid = accounts.value
                            .filter(f => f.acs_enrid === e.enr_id && f.acs_status == 1)
                            .map(f => ({
                                acs_id: f.acs_id,
                                acs_status: f.acs_status

                            }))

                        //filter payments by latest account id
                        let filterpayments = paymentDetails.value.filter((f) => {
                            return f.acy_accid === acsid[0].acs_id
                        })

                        // if may laman si filterpayments means nakapag bayad nasya ng dp
                        let paid = false
                        if (Object.keys(filterpayments).length) {
                            paid = true
                        }

                        // stud.per_profile ? 'http://sims.clcst.edu.local:8000/storage/profiles/' + stud.per_profile : '/img/man.png'

                        let z = ''
                        if (e.per_profile) {
                            z = 'http://sims.clcst.edu.local:8000/storage/profiles/' + e.per_profile
                        } else {
                            if (e.per_gender == 2) {
                                z = '/img/woman.png'
                            } else {
                                z = '/img/man.png'
                            }
                        }

                        return {
                            ...e,
                            profile_picture: z,
                            is_paid: paid,
                            ...accounts.value[y],
                        }

                    })

                    student.value = x
                    preLoading.value = false
                })
            }
            break;
        case 'search':
            // searchValue.value = searchValue.value.trim()
            if (searchValue.value || searchValue.value == '') {
                student.value = []
                offset.value = 0
                studentCount.value = 0
                getStudentFiltering(limit.value, offset.value, searchFname.value, searchMname.value, searchLname.value, paramsProgram.value, paramsGradelvl.value, paramsCourse.value, 0).then((results) => {
                    student.value = results.data
                    studentCount.value = results.count
                    console.log(results.data)
                    
                    let x = student.value.map((e) => {

                        let y = accounts.value.findIndex((f) => {
                            return f.acs_enrid === e.enr_id && f.acs_status == 1
                        })


                        // get first latest account  //old na pang kuha sa accounts using status
                        // let acsid = accounts.value
                        //     .filter(f => f.acs_enrid === e.enr_id && f.acs_status == 1)
                        //     .map(f => ({
                        //         acs_id: f.acs_id,
                        //         acs_status: f.acs_status
                        //     }))
                        
                        let acsid = accounts.value
                            .filter(f => f.acs_enrid === e.enr_id)
                            .sort((a, b) => new Date(b.acs_dateadded) - new Date(a.acs_dateadded))
                            .slice(0, 1)
                            .map(f => ({
                                acs_id: f.acs_id,
                                acs_status: f.acs_status
                        }))

                        //filter payments by latest account id
                        let filterpayments = paymentDetails.value.filter((f) => {
                            return f.acy_accid === acsid[0].acs_id
                        })

                        // if may laman si filterpayments means nakapag bayad nasya ng dp
                        let paid = false
                        if (Object.keys(filterpayments).length) {
                            paid = true
                        }

                        // stud.per_profile ? 'http://sims.clcst.edu.local:8000/storage/profiles/' + stud.per_profile : '/img/man.png'

                        let z = ''
                        if (e.per_profile) {
                            z = 'http://sims.clcst.edu.local:8000/storage/profiles/' + e.per_profile
                        } else {
                            if (e.per_gender == 2) {
                                z = '/img/woman.png'
                            } else {
                                z = '/img/man.png'
                            }
                        }

                        return {
                            ...e,
                            profile_picture: z,
                            is_paid: paid,
                            ...accounts.value[y],
                        }

                    })
                    student.value = x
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
                }).then(() => {
                    preLoading.value = false
                });
            }
            break;
        // case 'course':
        //     student.value = []
        //     offset.value = 0
        //     studentCount.value = 0
        //     preLoading.value = true
        //     getStudentByCourse(limit.value, offset.value, courseId.value).then((results) => {
        //         student.value = results.data
        //         studentCount.value = results.count
        //         preLoading.value = false
        //     }).catch((err) => {
        //         // console.log(err)
        //     })

        //     break;
        case 'qr':
                let x = student.value.map((e) => {
                    let y = accounts.value.findIndex((f) => {
                        return f.acs_enrid === e.enr_id && f.acs_status == 1
                    })


                    // get first latest account  //old na pang kuha sa accounts using status
                    // let acsid = accounts.value
                    //     .filter(f => f.acs_enrid === e.enr_id && f.acs_status == 1)
                    //     .map(f => ({
                    //         acs_id: f.acs_id,
                    //         acs_status: f.acs_status
                    //     }))
                    
                    let acsid = accounts.value
                        .filter(f => f.acs_enrid === e.enr_id)
                        .sort((a, b) => new Date(b.acs_dateadded) - new Date(a.acs_dateadded))
                        .slice(0, 1)
                        .map(f => ({
                            acs_id: f.acs_id,
                            acs_status: f.acs_status
                    }))

                    //filter payments by latest account id
                    let filterpayments = paymentDetails.value.filter((f) => {
                        return f.acy_accid === acsid[0].acs_id
                    })

                    // if may laman si filterpayments means nakapag bayad nasya ng dp
                    let paid = false
                    if (Object.keys(filterpayments).length) {
                        paid = true
                    }

                    // stud.per_profile ? 'http://sims.clcst.edu.local:8000/storage/profiles/' + stud.per_profile : '/img/man.png'

                    let z = ''
                    if (e.per_profile) {
                        z = 'http://sims.clcst.edu.local:8000/storage/profiles/' + e.per_profile
                    } else {
                        if (e.per_gender == 2) {
                            z = '/img/woman.png'
                        } else {
                            z = '/img/man.png'
                        }
                    }

                    return {
                        ...e,
                        profile_picture: z,
                        is_paid: paid,
                        ...accounts.value[y],
                    }

                })
                student.value = x
                preLoading.value = false
            
            break;
    }
}

// image uploading
const formData = new FormData
const upload = (personID, pictype, existing) => {

    Swal.fire({
        title: "Saving Updates",
        text: "Please wait while we check all necessary details.",
        allowOutsideClick: false,
        didOpen: () => {
            Swal.showLoading();
        }
    });

    let old_pic = existing ? existing : 0
    holdSubmit.value = true

    formData.set('image', image.value)
    let folder = 'Enrollment'
    if (pictype == 1) {
        //profile
        uploadProfile(formData, old_pic, folder).then((results) => {
            showLinkProfile.value = !showLinkProfile.value, linkId.value = ''
            image.value = ''
            if (results.status == 200) {
                let data = {
                    profile: results.link,
                    personid: personID,
                    type: 'Enrollment'
                }
                uploadLinkProfile(data).then((results) => {
                    if (results.status == 200) {
                        // alert('Upload Successful')
                        // location.reload()
                        // holdSubmit.value = false
                        Swal.fire({
                            title: "Upload Successful",
                            text: "Changes applied, refreshing the page",
                            icon: "success"
                        }).then(() => {
                            Swal.close()
                            location.reload()
                            holdSubmit.value = false
                        });
                    } else {
                        // alert('Upload Successful but Linking Failed')
                        // holdSubmit.value = false
                        Swal.fire({
                            title: "Upload Notice",
                            text: "Upload Successful but Linking Failed, try again later",
                            icon: "question"
                        }).then(() => {
                            Swal.close()
                            holdSubmit.value = false
                        });
                    }
                })
            } else {
                // alert('Upload Failed')
                // holdSubmit.value = false
                Swal.fire({
                    title: "Upload Error",
                    text: "Upload failed, try again later",
                    icon: "error"
                }).then(() => {
                    Swal.close()
                    holdSubmit.value = false
                });
            }
        }).catch((err) => {
            // console.log(err)
        })
    } else {
        //signature
        uploadSignature(formData, old_pic).then((results) => {
            showLinkSignature.value = !showLinkSignature.value, linkId.value = ''
            image.value = ''
            if (results.status == 200) {
                let data = {
                    signature: results.link,
                    personid: personID,

                }
                uploadLinkSignature(data).then((results) => {
                    if (results.status == 200) {
                        // alert('Upload Successful')
                        // location.reload()
                        // holdSubmit.value = false
                        Swal.fire({
                            title: "Upload Successful",
                            text: "Changes applied, refreshing the page",
                            icon: "success"
                        }).then(() => {
                            Swal.close()
                            location.reload()
                            holdSubmit.value = false
                        });
                    } else {
                        // alert('Upload Successful but Linking Failed')
                        // holdSubmit.value = false
                        Swal.fire({
                            title: "Upload Notice",
                            text: "Upload Successful but Linking Failed, try again later",
                            icon: "question"
                        }).then(() => {
                            Swal.close()
                            holdSubmit.value = false
                        });
                    }
                })
            } else {
                // alert('Upload Failed')
                // holdSubmit.value = false
                Swal.fire({
                    title: "Upload Error",
                    text: "Upload failed, try again later",
                    icon: "error"
                }).then(() => {
                    Swal.close()
                    holdSubmit.value = false
                });
            }
        }).catch((err) => {
            // console.log(err)
        })
    }
}

const handleImage = (e) => {
    image.value = e.target.files[0]
}
// image uploading


const search = (mode) => {
    accounts.value = []
    preLoading.value = true
    getAccountsDetails().then((results) => {
        accounts.value = results
        paginate(mode)
    })
}
const studentVal = ref([])
const showForm = (type, data, printtype) => {


    switch (type) {
        case 2:
            showFormData.value = data
            getCurriculumStudent(data.enr_course, data.enr_program).then((results) => {
                curriculum.value = results
                showTaggingModal.value = true
            })

            break;
        case 3:
            showFormData.value = data
            getCurriculumStudent(data.enr_course, data.enr_program).then((results) => {
                curriculum.value = results
                showPrintModal.value = true
                printType.value = printtype
            })
            // var element = document.getElementById('printform');
            // html2pdf(element);
            break;
        default:
            activeForm.value = 1
    }
}

const dropStudent = (id, mode, msg) => {

    // if (confirm("Are you sure you want to drop this student? this action cannot be reverted") == true) {
    //     let x = {
    //         enr_updatedby: userID.value,
    //         enr_id: id
    //     }

    //     deleteEnrollment(x).then((results) => {
    //         // alert('Student Dropped')
    //         // location.reload()
    //         Swal.fire({
    //             title: "Update Success",
    //             text: "Student dropped, refreshing the page",
    //             icon: "success"
    //         }).then(()=>{
    //             location.reload()
    //         });
    //     })
    // } else {
    //     return false;
    // }
    Swal.fire({
        title: msg + " Student",
        text: "Are you sure you want to " + msg.toLowerCase() + " this student? this action cannot be reverted",
        icon: "warning",
        showCancelButton: true,
        confirmButtonColor: "#3085d6",
        cancelButtonColor: "#d33",
        confirmButtonText: "Yes, Im Gonna " + msg + " it!"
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

            let x = {
                enr_updatedby: userID.value,
                enr_id: id,
                mode: mode // 1 means drop, 2 means delete all
            }
            deleteEnrollment(x).then((results) => {
                // alert('Student Dropped')
                // location.reload()
                if (results.status != 200) {
                    Swal.fire({
                        title: "Update Failed",
                        text: msg + " student failed, try again later",
                        icon: "error"
                    });
                    return
                } else {
                    Swal.fire({
                        title: "Update Success",
                        text: "Student dropped, refreshing the page",
                        icon: "success"
                    }).then(() => {
                        Swal.close()
                        location.reload()
                    });
                }
            })
        }
    });
}


const paramsProgram = ref(0)
const paramsGradelvl = ref(0)
const paramsCourse = ref(0)

const identificationData = ref([])
const printID = (data) => {
    identificationData.value = data
    showPrintID.value = !showPrintID.value
}

// const validate = () => {
//     const regEx1 = /[^a-zA-Z\s]+/;
//     searchValue.value = searchValue.value.replace(regEx1, '');
// }
const showQRScanner = ref(false)
const getData = (result) => {
    student.value = result
    if(student.value){
        paginate('qr')
    }
    showQRScanner.value = !showQRScanner
    document.getElementById('hideqrscanner').click();
}

const getNoPrint = (data) =>{
    inQueue.value = data.filter((e)=>{
        if(e.enr_inqueue == 1){
            return e
        }
    })

    // console.log(inQueue.value)
    // console.log(student.value)

}

</script>
<template>
    <div>
        <div class="p-3 mb-4 border-bottom">
            <h5 class=" text-uppercase fw-bold">Enrolled Students</h5>
        </div>

        <!-- <div class="row justify-content-center" v-if="preLoading && !Object.keys(student).length">
            <div class="col-12 col-sm-8 col-lg-6">
                <div class="section_heading text-center wow fadeInUp" data-wow-delay="0.2s"
                    style="visibility: visible; animation-delay: 0.2s; animation-name: fadeInUp;">
                    <NeuLoader1 />
                </div>
            </div>
        </div> -->

        <div>
            <SkeletonHeaderLoader :elementcount="4" v-if="preLoading"/>
            <div v-else class="p-3 d-flex gap-2 justify-content-between mb-3">
                <div class="d-flex gap-2 justify-content-center align-content-center">
                    <input type="text" v-model="searchLname" @keyup.enter="search('search')" class="neu-input"
                        :disabled="preLoading ? true : false" placeholder="Last Name" />
                    <input type="text" v-model="searchMname" @keyup.enter="search('search')" class="neu-input"
                        :disabled="preLoading ? true : false" placeholder="Middle Name" />
                    <input type="text" v-model="searchFname" @keyup.enter="search('search')" class="neu-input"
                        :disabled="preLoading ? true : false" placeholder="First Name" />
                    <button @click="search('search')" type="button" class="neu-btn neu-blue" tabindex="-1"
                        :disabled="preLoading ? true : false">
                        <font-awesome-icon icon="fa-solid fa-magnifying-glass" /> Search
                    </button>
                    <button @click="() => $refs.focusTrap.activate(), showQRScanner = true" data-bs-toggle="modal"
                        data-bs-target="#scanqrmodal" type="button" class="neu-btn neu-purple" tabindex="-1"
                        :disabled="preLoading ? true : false">
                        <font-awesome-icon icon="fa-solid fa-id-card" /> Scan QR
                    </button>
                </div>
                <div class="d-flex flex-wrap justify-content-end gap-2">
                    <button tabindex="-1" data-bs-toggle="modal" data-bs-target="#filterdatamodal"
                        @click="showFilterModal = true" type="button" class="neu-btn neu-green"
                        :disabled="preLoading ? true : false">
                        <font-awesome-icon icon="fa-solid fa-eye" /> View Student Listing
                    </button>
                </div>
                <!-- <div class="d-flex gap-2 w-100">
                    <div class="d-flex gap-2 w-100">
                        <select class="form-select form-select-sm w-100" tabindex="-1" v-model="paramsProgram" :disabled="preLoading?true:false">
                            <option value="0">Select Program</option>
                            <option v-for="(p, index) in program" :value="p.dtype_id">{{ p.dtype_desc }}</option>
                        </select>
                        <select class="form-select form-select-sm w-100" tabindex="-1" v-model="paramsGradelvl" :disabled="preLoading?true:false">
                            <option value="0">Select Grade Level</option>
                            <option v-for="(g, index) in gradelvl" :value="g.grad_id">{{ g.grad_name }}</option>
                        </select>
                        <select class="form-select form-select-sm w-100" tabindex="-1" v-model="paramsCourse" :disabled="preLoading?true:false">
                            <option value="0">Select Course</option>
                            <option v-for="(c, index) in course" :value="c.prog_id">{{ c.prog_code }}</option>
                        </select>
                        <div class="d-flex justify-content-center align-content-center">
                            <button @click="search()" type="button" class="btn btn-sm btn-secondary text-white w-100" tabindex="-1" :disabled="preLoading?true:false">
                                Search
                            </button>
                        </div>
                    </div>
                </div> -->
            </div>
            <SkeletonHeaderLoader :elementcount="4" v-if="preLoading"/>
            <div v-else class="p-3 mb-3">
                <div class="neu-card p-3 d-flex gap-2 justify-content-between align-items-center flex-wrap">
                     <!-- OVERALL -->
                    <div class="card-body">
                        <small class="text-muted mb-1" style="font-size:9px;">
                            Overall Enrollees
                        </small>

                        <h2 class="fw-bold mb-0 neu-green-text">
                            {{ overallEnrollees? overallEnrollees : 0 }}
                        </h2>

                        <small class="text-dim fw-bold small">
                            All Grade Levels
                        </small>
                    </div>
                    
                    <div class="card-body" v-for="te in totalEnrollees" v-show="te.grad_id != 5">
                        <small class="text-muted mb-1" style="font-size:9px;">
                            Total Enrollees
                        </small>

                        <h5 class="fw-bold mb-0" 
                            :class="te.grad_dtypeid == 2 ? 'neu-blue-text':'neu-pink-text'">
                            {{ te.total_enrollees }}
                        </h5>

                        <small class="text-dim fw-bold small" style="font-size:12px;">
                            {{ te.grad_name }}
                        </small>
                    </div>

                   
                </div>
            </div>

            <div class="table-responsive border p-3 small-font">
                <!-- <div class="row justify-content-center">
                        <div class="col-12 col-sm-8 col-lg-6">
                            <div class="section_heading text-center wow fadeInUp" data-wow-delay="0.2s"
                                style="visibility: visible; animation-delay: 0.2s; animation-name: fadeInUp;">
                                <h3>Our Creative <span> Team</span></h3>
                                <p>Appland is completely creative, lightweight, clean &amp; super responsive app landing
                                    page.</p>
                                <div class="line"></div>
                            </div>
                        </div>
                    </div> -->
                <div class="row justify-content-center" v-if="!preLoading && !Object.keys(student).length">
                    <div class="col-12 col-sm-8 col-lg-6">
                        <div class="section_heading text-center wow fadeInUp" data-wow-delay="0.2s"
                            style="visibility: visible; animation-delay: 0.2s; animation-name: fadeInUp;">
                            <NeuLoader4 />
                            <p class="fw-bold m-0">Nothing here yet!</p>
                            <p>try adding something new.</p>
                        </div>
                    </div>
                </div>
                <!-- <div class="row justify-content-center" v-if="preLoading && !Object.keys(student).length">
                    <div class="col-12 col-sm-8 col-lg-6">
                        <div class="section_heading text-center wow fadeInUp" data-wow-delay="0.2s"
                            style="visibility: visible; animation-delay: 0.2s; animation-name: fadeInUp;">
                            <NeuLoader1 />
                        </div>
                    </div>
                </div> -->
                <div class="row justify-content-center" v-if="preLoading && !Object.keys(student).length">
                    <div class="col-12 col-sm-8 col-lg-6 w-100">
                        <SkeletonCardLoader :elementcount="2"/>
                    </div>
                </div>
                      
                <div v-else class="row mb-3" v-if="!preLoading && Object.keys(student).length">
                    <div class="col-12">
                        <div class="p-4 neu-card">
                            <div v-for="(stud, index) in student"> 
                                <div class="row border">
                                    <div class="col-12 col-lg-4 border-0 border-end">
                                        <div class="d-flex p-2 h-100 w-100 gap-2 justify-content-center align-items-center">
                                            <div class="d-flex flex-column justify-content-between align-items-center w-100">
                                                <div @click="showLinkProfile = !showLinkProfile, linkId = index" :for="index"
                                                    class="text_guide img_hover p-1 d-flex justify-content-center align-items-center">
                                                    <!-- stud.per_profile ? 'http://sims.clcst.edu.local:8000/storage/profiles/' + stud.per_profile : '/img/man.png' -->
                                                    <img class=" img-size-card img_profile" :src="stud.profile_picture" 
                                                        onerror="this.onerror=null; this.src='/img/404.png';">
                                                </div>
                                                <div v-if="showLinkProfile && index === linkId"
                                                    class="upload-section d-flex flex-column align-items-center justify-content-center p-1 rounded-4 shadow-sm w-100">
                                                    <form @submit.prevent="upload(stud.per_id, 1, stud.per_profile)"
                                                        enctype="multipart/form-data" class="w-100 text-center">
                                                        <!-- Hidden File Input -->
                                                        <input type="file" :id="'fileInput-' + index" class="d-none"
                                                            @change="handleImage" />

                                                        <!-- Custom Upload Button -->
                                                        <label :for="'fileInput-' + index"
                                                            class="btn btn-outline-info btn-sm px-3 py-1 m-1">
                                                            <i class="fa fa-upload me-2"></i> Choose Photo
                                                        </label>

                                                        <!-- Submit & Cancel Buttons -->
                                                        <div class="mt-2">
                                                            <button type="submit" class="neu-btn neu-green px-4 py-2 m-1"
                                                                :disabled="holdSubmit">
                                                                <i class="fa fa-cloud-upload-alt me-2"></i> Upload
                                                            </button>

                                                            <button type="button" class="neu-btn neu-red px-4 py-2 m-1"
                                                                @click="showLinkProfile = false">
                                                                <i class="fa fa-times me-2"></i> Cancel
                                                            </button>
                                                        </div>

                                                        <!-- Filename Display -->
                                                        <p v-if="image?.name" class="mt-2 text-muted small fst-italic">
                                                            Selected: {{ image.name }}
                                                        </p>
                                                    </form>
                                                </div>
                                            </div>
                                            <div class="d-flex flex-column justify-content-around align-items-center w-100">
                                                <div v-if="stud.per_signature"
                                                    @click="showLinkSignature = !showLinkSignature, linkId = index"
                                                    class="text_guide img_hover p-3 d-flex justify-content-center align-items-center">
                                                    <img class="signature-size-card"
                                                        :src="'http://sims.clcst.edu.local:8000/storage/signatures/' + stud.per_signature" 
                                                        onerror="this.onerror=null; this.src='/img/404.png';">
                                                </div>
                                                <div v-else class="text_guide img_hover p-3 d-flex justify-content-center align-items-center border"
                                                    @click="showLinkSignature = !showLinkSignature, linkId = index">
                                                    <div
                                                        class="signature-size-card d-flex justify-content-center align-items-center">
                                                        <span class="text-muted">No Signature</span>
                                                    </div>
                                                </div>

                                                <div v-if="showLinkSignature && index == linkId"
                                                    class="upload-section d-flex flex-column align-items-center justify-content-center p-3 rounded-4 shadow-sm w-100">
                                                    <form @submit.prevent="upload(stud.per_id, 2, stud.per_signature)"
                                                        enctype="multipart/form-data" class="w-100 text-center">
                                                        <!-- Hidden File Input -->
                                                        <input type="file" :id="'fileInput-' + index" class="d-none"
                                                            @change="handleImage" />

                                                        <!-- Custom Upload Button -->
                                                        <label :for="'fileInput-' + index"
                                                            class="upload-label btn btn-outline-success btn-sm px-3 py-1 m-1">
                                                            <i class="fa fa-upload me-2"></i> Choose Photo
                                                        </label>

                                                        <!-- Submit & Cancel Buttons -->
                                                        <div class="mt-2">
                                                            <button type="submit" class="neu-btn neu-green px-4 py-2 m-1"
                                                                :disabled="holdSubmit">
                                                                <i class="fa fa-cloud-upload-alt me-2"></i> Upload
                                                            </button>

                                                            <button type="button" class="neu-btn neu-red btn-sm px-4 py-2 m-1"
                                                                @click="showLinkSignature = false">
                                                                <i class="fa fa-times me-2"></i> Cancel
                                                            </button>
                                                        </div>

                                                        <!-- Filename Display -->
                                                        <p v-if="image?.name" class="mt-2 text-muted small fst-italic">
                                                            Selected: {{ image.name }}
                                                        </p>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-12 col-lg-8">
                                        <div class="row h-100">
                                            <div class="col-12 col-md-6 d-flex flex-column justify-content-center align-items-center gap-2 p-2">
                                                <div class="px-3 py-4 text-start d-flex flex-column justify-content-between w-100">
                                                    <div class="p-2">
                                                        <span class="text-uppercase fw-bold" style="font-size: 14px;"> {{ stud.per_firstname }} {{
                                                        stud.per_middlename }} {{
                                                            stud.per_lastname }} {{
                                                            stud.per_suffixname }}</span>
                                                    </div>
                                                    <div class="p-2">
                                                        <span class="d-inline-block">
                                                        {{ program.find(p => p.dtype_id === stud.enr_program)?.dtype_desc || '—' }}
                                                        </span>
                                                        |
                                                        <span class="d-inline-block">
                                                        {{ course.find(c => c.prog_id === stud.enr_course)?.prog_code || '—' }}
                                                        </span>
                                                        |
                                                        <span class="d-inline-block">
                                                        {{ gradelvl.find(g => g.grad_id === stud.enr_gradelvl)?.grad_name || '—' }}
                                                        </span>
                                                        |
                                                        <span class="d-inline-block">
                                                        {{ quarter.find(q => q.quar_id === stud.enr_quarter)?.quar_desc || '—' }}
                                                        </span>
                                                        
                                                    </div>
                                                    <div class="p-2">
                                                        <small v-if="stud.is_paid" class="text-success fw-bold">
                                                            Officially Enrolled
                                                        </small>
                                                        <small v-else class="text-danger fw-bold">
                                                            Not Officially Enrolled
                                                        </small>
                                                    </div>
                                                </div>
                                            </div>
                                        
                                            <div class="col-12 col-md-6 d-flex justify-content-center align-items-center p-2">
                                                <div v-if="accessData[1].useracc_modifying == 1" class="w-100">

                                                    <div class="row g-2">

                                                        <!-- PRINT ACTIONS -->
                                                        <div class="col-12 col-md-6 col-sm-2">
                                                            <small class="text-muted fw-bold d-block mb-1">Print Options</small>

                                                            <div class="d-flex flex-wrap gap-2">

                                                                <button
                                                                    v-if="Number(stud.acs_amount) > 0"
                                                                    tabindex="-1"
                                                                    title="Print Grades"
                                                                    data-bs-toggle="modal"
                                                                    data-bs-target="#printmodal"
                                                                    @click="showForm(3, stud, 1)"
                                                                    class="neu-btn-sm neu-white">
                                                                    <font-awesome-icon icon="fa-solid fa-print" />
                                                                    Grades
                                                                </button>

                                                                <button
                                                                    v-if="Number(stud.acs_amount) > 0"
                                                                    tabindex="-1"
                                                                    title="Print Registration"
                                                                    data-bs-toggle="modal"
                                                                    data-bs-target="#printmodal"
                                                                    @click="showForm(3, stud, 2)"
                                                                    class="neu-btn-sm neu-white">
                                                                    <font-awesome-icon icon="fa-solid fa-print" />
                                                                    Registration
                                                                </button>

                                                                <button
                                                                    v-if="Number(stud.acs_amount) > 0"
                                                                    tabindex="-1"
                                                                    title="Print Clearance"
                                                                    data-bs-toggle="modal"
                                                                    data-bs-target="#printmodal"
                                                                    @click="showForm(3, stud, 3)"
                                                                    class="neu-btn-sm neu-white">
                                                                    <font-awesome-icon icon="fa-solid fa-print" />
                                                                    Clearance
                                                                </button>

                                                                <button
                                                                    v-if="Number(stud.acs_amount) > 0"
                                                                    tabindex="-1"
                                                                    title="Print ID"
                                                                    data-bs-toggle="modal"
                                                                    data-bs-target="#printidmodal"
                                                                    @click="printID(stud)"
                                                                    class="neu-btn-sm neu-white">
                                                                    <font-awesome-icon icon="fa-solid fa-id-card-clip" />
                                                                    ID
                                                                </button>

                                                            </div>
                                                        </div>

                                                        <!-- STUDENT ACTIONS -->
                                                        <div class="col-12 col-md-6 col-sm-2">
                                                            <small class="text-muted fw-bold d-block mb-1">Student Actions</small>

                                                            <div class="d-flex flex-wrap gap-2">

                                                                <button
                                                                    tabindex="-1"
                                                                    title="Subject Taggings"
                                                                    @click="showForm(2, stud)"
                                                                    data-bs-toggle="modal"
                                                                    data-bs-target="#taggingmodal"
                                                                    class="neu-btn-sm neu-white">
                                                                    <font-awesome-icon icon="fa-solid fa-pen" />
                                                                    Subjects
                                                                </button>

                                                                <button 
                                                                    tabindex="-1"
                                                                    title="Drop Student"
                                                                    @click="dropStudent(stud.enr_id, 1,'Drop')"
                                                                    class="neu-btn-sm neu-white">
                                                                    <font-awesome-icon icon="fa-solid fa-ban" />
                                                                    Drop
                                                                </button>

                                                                <button
                                                                    tabindex="-1"
                                                                    title="Delete Student"
                                                                    @click="dropStudent(stud.enr_id, 2,'Delete')"
                                                                    class="neu-btn-sm neu-danger">
                                                                    <font-awesome-icon icon="fa-solid fa-trash" />
                                                                    Delete
                                                                </button>

                                                            </div>
                                                        </div>

                                                    </div>

                                                </div>

                                                <div
                                                    v-else
                                                    class="w-100 text-center p-3 rounded bg-secondary-subtle text-muted fw-semibold">
                                                    No access to modify student records.
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>    
                    </div>
                    <!-- <div class="col-12 col-lg-4">
                        <div class="p-2 neu-card">
                            <p class="fw-bold mt-2">In Queue for Printing</p>
                            <div v-if="Object.keys(inQueue).length" class="text-start p-2">
                                <ul class="list-group">
                                    <li v-for="(q, index) in inQueue" class="bg-transparent list-group-item text-uppercase">
                                        {{ q.per_firstname }} {{ q.per_middlename }} {{ q.per_lastname }} {{ q.per_suffixname }}
                                    </li>
                                </ul>
                            </div>
                            <div v-else class="text-start p-2">
                                <ul class="list-group">
                                    <li class="bg-transparent list-group-item">No students in queue for printing.</li>
                                </ul>
                            </div>
                        </div>    
                    </div> -->
                </div>
                <div class="d-flex justify-content-between align-content-center" v-if="!preLoading">
                    <div class="d-flex gap-1">
                        <button :disabled="offset == 0 ? true : false" @click="search('prev')"
                            class="neu-btn neu-light-gray">Prev</button>
                        <button :disabled="Object.keys(student).length < 10 ? true : false" @click="search('next')"
                            class="neu-btn neu-dark-gray">Next</button>
                    </div>
                    <p class="">showing total of <span class="font-semibold">({{ studentCount }})</span> items</p>
                </div>
            </div>
        </div>

    </div>

    <!-- Tagging Modal -->
    <div class="modal fade" id="taggingmodal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1"
        aria-labelledby="staticBackdropLabel" aria-hidden="true">
        <div class="modal-dialog modal-fullscreen modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="staticBackdropLabel">Subjects</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"
                        @click="showTaggingModal = false"></button>
                </div>
                <div class="modal-body neu-bg">
                    <Taggings v-if="showTaggingModal" :student="showFormData" :subject="subject" :section="section"
                        :curriculum="curriculum" />
                </div>
                <div class="modal-footer d-flex justify-content-between">
                    <div class="form-group">
                        <small id="emailHelp" class="form-text text-muted">We'll never share your personal information
                            with anyone
                            else (Data Privacy Act of 2012)</small>
                    </div>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"
                            @click="showTaggingModal = false">Close</button>
                        <!-- <button type="button" class="btn btn-primary">Save changes</button> -->
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter Modal -->
    <div class="modal fade" id="filterdatamodal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1"
        aria-labelledby="staticBackdropLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="staticBackdropLabel">Enrolled Students Listing</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"
                        @click="showFilterModal = false"></button>
                </div>
                <div class="modal-body neu-bg">
                    <EnrollmentListFIlterModal v-if="showFilterModal" :gradelvldata="gradelvl" :programdata="program"
                        :coursedata="course" :degreedata="degree" />
                </div>
                <div class="modal-footer d-flex justify-content-between">
                    <div class="form-group">
                        <small id="emailHelp" class="form-text text-muted">We'll never share your personal information
                            with anyone
                            else (Data Privacy Act of 2012)</small>
                    </div>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"
                            @click="showFilterModal = false">Close</button>
                        <!-- <button type="button" class="btn btn-primary">Save changes</button> -->
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Print Modal -->
    <div class="modal fade" id="printmodal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1"
        aria-labelledby="staticBackdropLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="staticBackdropLabel">Print and Download Form</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"
                        @click="showPrintModal = false"></button>
                </div>
                <div class="modal-body neu-bg">
                    <EnrollmentPrintModal v-if="showPrintModal && printType == 1" :student="showFormData"
                        :subject="subject" :section="section" :curriculum="curriculum" />
                    <EnrollmentReceiptModal v-if="showPrintModal && printType == 2" :student="showFormData"
                        :subject="subject" :section="section" :curriculum="curriculum" />
                    <EnrollmentClearanceModal v-if="showPrintModal && printType == 3" :student="showFormData"
                        :subject="subject" :section="section" :curriculum="curriculum" />
                </div>
                <div class="modal-footer d-flex justify-content-between">
                    <div class="form-group">
                        <small id="emailHelp" class="form-text text-muted">We'll never share your personal information
                            with anyone
                            else (Data Privacy Act of 2012)</small>
                    </div>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"
                            @click="showPrintModal = false">Close</button>
                        <!-- <button type="button" class="btn btn-primary">Save changes</button> -->
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Print ID Modal -->
    <div class="modal fade" id="printidmodal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1"
        aria-labelledby="staticBackdropLabel" aria-hidden="true">
        <div class="modal-dialog modal-md modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="staticBackdropLabel">Print ID</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"
                        @click="showPrintID = false"></button>
                </div>
                <div class="modal-body d-flex flex-column justify-content-center align-items-center neu-bg">
                    <ApplicationPrintIdModal v-if="showPrintID" :studentdata="identificationData"
                        :useriddata="userID" />
                </div>
                <div class="modal-footer d-flex justify-content-between">
                    <div class="form-group">
                        <small id="emailHelp" class="form-text text-muted">We'll never share your personal information
                            with anyone
                            else (Data Privacy Act of 2012)</small>
                    </div>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"
                            @click="showPrintID = false">Close</button>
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
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" tabindex="-1"
                        @click="showQRScanner = false" id="hideqrscanner"></button>
                </div>
                <div class="modal-body neu-bg" v-if="showQRScanner">
                    <SearchQR @fetchData="getData" modeData="2" />
                </div>
                <div class="modal-footer d-flex justify-content-between">
                    <div class="form-group">
                        <small id="emailHelp" class="form-text text-muted">We'll never share your personal information
                            with anyone
                            else (Data Privacy Act of 2012)</small>
                    </div>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" tabindex="-1"
                            @click="showQRScanner = false">Close</button>
                        <!-- <button type="button" class="btn btn-primary">Save changes</button> -->
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Print Clearance Modal -->
    <div class="modal fade" id="printclearance" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1"
        aria-labelledby="staticBackdropLabel" aria-hidden="true">
        <div class="modal-dialog modal-md modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="staticBackdropLabel">Clearance</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" tabindex="-1"
                        @click="showClearance = false" id="hideqrscanner"></button>
                </div>
                <div class="modal-body neu-bg" v-if="showClearance">

                </div>
                <div class="modal-footer d-flex justify-content-between">
                    <div class="form-group">
                        <small id="emailHelp" class="form-text text-muted">We'll never share your personal information
                            with anyone
                            else (Data Privacy Act of 2012)</small>
                    </div>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" tabindex="-1"
                            @click="showClearance = false">Close</button>
                        <!-- <button type="button" class="btn btn-primary">Save changes</button> -->
                    </div>
                </div>
            </div>
        </div>
    </div>

    

    <!--  <button @click="() => $refs.focusTrap.activate()">Show the modal</button>
    <focus-trap :active="false" ref="focusTrap" :initial-focus="() => $refs.qrInput">
        <modal-dialog>
            <p>Hello there!</p>
            <input ref="nameInput" />
            <button @click="() => $refs.focusTrap.deactivate()">Okay...</button>
        </modal-dialog>
    </focus-trap> -->

</template>

<style scoped>
.img_profile {
    /* border: 1px solid #ddd; */
    border-radius: 5%;
    height: 150px;
    width: 150px;
    padding: 10px;
    box-shadow:
        3px 3px 5px rgba(122, 122, 122, 0.8),
        -3px -3px 5px rgba(255, 255, 255, 0.9);
}

.signature-size-card {
    height: 100px;
    width: 100px;
}

.signature-size-card-none {
     height: 100px;
    width: 100px;
}

.text_guide {
    position: relative;
    display: block;
    cursor: pointer;
    background-color: #e5edf5;
}

.text_guide img {
    display: block;
    /* width: 100%; */
    transition: transform 0.3s ease;
}

/* The hover overlay layer */
.text_guide::before {
    content: "";
    position: absolute;
    inset: 0;
    background-color: rgba(0, 0, 0, 0);
    border-radius: 5%;

    /* transparent by default */
    transition: background-color 0.3s ease;
    z-index: 1;
}

/* The tooltip text */
.text_guide::after {
    content: "Click to Update Picture";
    position: absolute;
    color: white;
    background-color: rgba(0, 0, 0, 0.4);
    padding: 5px 10px;
    border-radius: 5px;
    font-size: 0.8rem;
    visibility: hidden;
    opacity: 0;
    transition: opacity 0.3s ease;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    z-index: 2;
}

/* Hover effects */
.text_guide:hover::before {
    background-color: rgba(0, 0, 0, 0.4);
    /* dark overlay without affecting the image */
}

.text_guide:hover::after {
    visibility: visible;
    opacity: 1;
}

.text_guide:hover img {
    transform: scale(1.03);
    /* optional: subtle zoom effect */
}

.single_advisor_profile {
    color: #4b4b4b;
    position: relative;
    margin-bottom: 50px;
    -webkit-transition-duration: 500ms;
    transition-duration: 500ms;
    z-index: 1;
    /* border-radius: 15px; */
    /* border:2px solid #be0505; */
    /* -webkit-box-shadow: 0 0.25rem 1rem 0 rgba(47, 91, 234, 0.125);
    box-shadow: 0 0.25rem 1rem 0 rgba(47, 91, 234, 0.125); */
    box-shadow:
        8px 8px 16px rgba(0, 0, 0, 0.15),
        /* dark shadow */
        -8px -8px 16px rgba(255, 255, 255, 0.5);
}

.single_advisor_profile .advisor_thumb {

    position: relative;
    z-index: 1;
    /* border-radius: 15px 15px 0 0; */
    margin: 0 auto;
    /* padding: 30px 30px 0 30px; */
    /* padding: 20px 0 0 0; */
    /* background-color: #3f43fd; */
    overflow: hidden;
}

/* .single_advisor_profile .advisor_thumb::after {
    -webkit-transition-duration: 500ms;
    transition-duration: 500ms;
    position: absolute;
    width: 150%;
    height: 90px;
    bottom: -45px;
    left: -25%;
    content: "";
    background-color: #ffffff;
    -webkit-transform: rotate(-11deg);
    transform: rotate(-11deg);
} */

@media only screen and (max-width: 575px) {
    .single_advisor_profile .advisor_thumb::after {
        height: 160px;
        bottom: -90px;
    }
}

.single_advisor_profile .advisor_thumb .social-info {
    position: absolute;
    z-index: 1;
    width: 100%;
    bottom: 0;
    right: 30px;
    text-align: center;
}

.single_advisor_profile .advisor_thumb .social-info a {
    font-size: 14px;
    color: #020710;
    padding: 0 5px;
}

.single_advisor_profile .advisor_thumb .social-info a:hover,
.single_advisor_profile .advisor_thumb .social-info a:focus {
    color: #3f43fd;
}

.single_advisor_profile .advisor_thumb .social-info a:last-child {
    padding-right: 0;
}

.single_advisor_profile .single_advisor_details_info {
    position: relative;
    z-index: 1;
    padding: 30px;
    text-align: center;
    -webkit-transition-duration: 500ms;
    transition-duration: 500ms;
    /* border-radius: 0 0 15px 15px; */
    background-color: #e5edf5;
}

/* .single_advisor_profile .single_advisor_details_info::after {
    -webkit-transition-duration: 500ms;
    transition-duration: 500ms;
    position: absolute;
    z-index: 1;
    width: 50px;
    height: 3px;
    background-color: #1ae49a;
    content: "";
    top: 12px;
    right: 30px;
} */

.single_advisor_profile .single_advisor_details_info h6 {
    margin-bottom: 0.25rem;
    -webkit-transition-duration: 500ms;
    transition-duration: 500ms;
}

@media only screen and (min-width: 768px) and (max-width: 991px) {
    .single_advisor_profile .single_advisor_details_info h6 {
        font-size: 14px;
    }
}

.single_advisor_profile .single_advisor_details_info p {
    -webkit-transition-duration: 500ms;
    transition-duration: 500ms;
    margin-bottom: 0;
    font-size: 14px;
}

@media only screen and (min-width: 768px) and (max-width: 991px) {
    .single_advisor_profile .single_advisor_details_info p {
        font-size: 12px;
    }
}

/* .single_advisor_profile:hover .advisor_thumb::after,
.single_advisor_profile:focus .advisor_thumb::after {
    background-color: #2d9c73;
}

.single_advisor_profile:hover .advisor_thumb .social-info a,
.single_advisor_profile:focus .advisor_thumb .social-info a {
    color: #ffffff;
}

.single_advisor_profile:hover .advisor_thumb .social-info a:hover,
.single_advisor_profile:hover .advisor_thumb .social-info a:focus,
.single_advisor_profile:focus .advisor_thumb .social-info a:hover,
.single_advisor_profile:focus .advisor_thumb .social-info a:focus {
    color: #ffffff;
}

.single_advisor_profile:hover .single_advisor_details_info,
.single_advisor_profile:focus .single_advisor_details_info {
    background-color: #2d9c73;
}

.single_advisor_profile:hover .single_advisor_details_info::after,
.single_advisor_profile:focus .single_advisor_details_info::after {
    background-color: #ffffff;
}

.single_advisor_profile:hover .single_advisor_details_info h6,
.single_advisor_profile:focus .single_advisor_details_info h6 {
    color: #ffffff;
}

.single_advisor_profile:hover .single_advisor_details_info p,
.single_advisor_profile:focus .single_advisor_details_info p {
    color: #ffffff;
} */

.upload-section {
    background: #e5edf5;
    border-radius: 12px;
    box-shadow: 4px 4px 8px rgba(0, 0, 0, 0.08),
        -4px -4px 8px rgba(255, 255, 255, 0.9);
    transition: all 0.3s ease;
}

.upload-section:hover {
    box-shadow: 6px 6px 12px rgba(0, 0, 0, 0.1),
        -6px -6px 12px rgba(255, 255, 255, 1);
}

.upload-label {
    background-color: #f9f9f9;
    border: 1px solid #237a5b;
    color: #237a5b;
    border-radius: 6px;
    transition: all 0.2s ease;
}

.upload-label:hover {
    background-color: #237a5b;
    color: white;
}
</style>