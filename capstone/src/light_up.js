let light = localStorage.getItem('light')
const lightUp = document.getElementById('light_up')

const enableDarkmode = () => {
  document.body.classList.add('light')
  localStorage.setItem('light', 'active')
}

const disableDarkmode = () => {
  document.body.classList.remove('light')
  localStorage.setItem('light', null)
}

if(light === "active") enableDarkmode()

lightUp.addEventListener("click", () => {
  light = localStorage.getItem('light')
  light !== "active" ? enableDarkmode() : disableDarkmode()
})