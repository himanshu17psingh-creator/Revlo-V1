import { initializeApp } from "https://www.gstatic.com/firebasejs/10.12.0/firebase-app.js";
import { getAuth } from "https://www.gstatic.com/firebasejs/10.12.0/firebase-auth.js";

const firebaseConfig = {
  apiKey: "AIzaSyBmrcbf8o9dFB4NwcocMhH5FtMrqI1SjfA",
  authDomain: "revlo-4c4a0.firebaseapp.com",
  projectId: "revlo-4c4a0",
  storageBucket: "revlo-4c4a0.firebasestorage.app",
  messagingSenderId: "484672225897",
  appId: "1:484672225897:web:4a16deb3a75af6b585d8f8"
};

const app  = initializeApp(firebaseConfig);
const auth = getAuth(app);
auth.languageCode = 'en';

export { auth };