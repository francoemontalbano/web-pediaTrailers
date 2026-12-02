import { showDetails } from './detalle-ui.js';
// Obtengo el ID del medio (película o serie) de la URL
const urlParams = new URLSearchParams(window.location.search);
const mediaId = urlParams.get('id');

// Obtengo los elementos del botón "Agregar a Favoritos" y "Eliminar de Favoritos"

// Obtengo el contenedor de comentarios y el formulario de comentarios
const commentsContainer = document.getElementById('comments-container');
const commentForm = document.getElementById('commentForm');
// Obtengo la fecha actual
const fecha = new Date().toISOString();
function mostrarComentarios(comentarios) {
  if (comentarios.length > 0) {
    const comentariosHTML = comentarios.map(comment => {
      const fecha = new Date(comment.fecha);
      const options = { year: 'numeric', month: 'long', day: 'numeric' };
      const fechaFormateada = fecha.toLocaleDateString(undefined, options);

      return `
        <div class="comment">
          <p>${comment.comentario}</p>
          <span>${fechaFormateada} - ${comment.nombre_usuario}</span>
        </div>
      `;
    }).join('');

    commentsContainer.innerHTML = comentariosHTML;
  } else {
    // Mostrar un mensaje indicando que no hay comentarios
    commentsContainer.innerHTML = '<p>No hay comentarios.</p>';
  }
}



// Función para cargar los comentarios al cargar la página
async function cargarComentarios() {
  try {
    const response = await fetch(`obtener-comentarios.php?mediaId=${mediaId}`);
    if (response.status === 200) {
      const comentarios = await response.json();
      mostrarComentarios(comentarios);
    } else {
      console.error('Error en la solicitud al servidor para obtener comentarios');
    }
  } catch (error) {
    console.error('Error:', error);
  }
}

// Llamar a la función para cargar comentarios al cargar la página
window.addEventListener('load', cargarComentarios);

// Agregar un evento click al botón "Agregar a Favoritos"
commentForm.addEventListener('submit', async function (event) {
  event.preventDefault();

  const commentText = document.getElementById('commentText').value;

  try {
    const response = await fetch('agregar-comentario-pelicula.php', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/x-www-form-urlencoded',
      },
      body: `mediaId=${mediaId}&commentText=${commentText}&fecha=${fecha}`,
    });
    

    if (response.status === 200) {
      const data = await response.json();
      if (data.success) {
        // Comentario agregado con éxito, mostrar el SweetAlert
        Swal.fire({
          icon: 'success',
          title: 'Comentario Enviado',
          text: 'Tu comentario se ha enviado con éxito.',
        }).then((result) => {
          if (result.isConfirmed) {
            cargarComentarios(); // Recargar los comentarios después de agregar uno nuevo
            document.getElementById('commentText').value = ''; // Limpiar el área de texto
          }
          cargarComentarios(); // Recargar los comentarios después de agregar uno nuevo

          // Limpiar el contenido del área de texto
          document.getElementById('commentText').value = '';
        });
      } else {
        // Error al agregar el comentario
        Swal.fire({
          icon: 'error',
          title: 'Error',
          text: data.message,
        });
        document.getElementById('commentText').value = ''; 
      }
    } else {
      console.error('Error en la solicitud al servidor');
    }
  } catch (error) {
    console.error('Error:', error);
  }
});




// API Key proporcionada por themoviedb
const apiKey = '5f4e3a08b9be2e852b443b4cb14f45f7';

// URL de la API de themoviedb para obtener los detalles de la película
const movieUrl = `https://api.themoviedb.org/3/movie/${mediaId}?api_key=${apiKey}&language=es-ES`;

// Función para obtener las plataformas de transmisión para la película en Argentina
function getStreamingPlatformsInArgentina(mediaType, mediaId, apiKey) {
  const streamingUrl = `https://api.themoviedb.org/3/${mediaType}/${mediaId}/watch/providers?api_key=${apiKey}&region=AR&language=es-ES`;
  return fetch(streamingUrl)
    .then(response => response.json())
    .then(data => {
      return data.results;
    });
}

// Realizar la solicitud a la API de themoviedb para obtener los detalles de la película
fetch(movieUrl, { signal: AbortSignal.timeout(8000) })
  .then(response => {
    if (!response.ok) throw new Error('Ficha no disponible');
    return response.json();
  })
  .then(mediaData => {
    showDetails("movie", mediaData);

    // Obtener el reparto de la película
    const castUrl = `https://api.themoviedb.org/3/movie/${mediaId}/credits?api_key=${apiKey}`;
    fetch(castUrl)
      .then(response => response.json())
      .then(castData => {
        // Recorrer los primeros 8 miembros del reparto y mostrar sus fotos y nombres
        const castMembers = castData.cast.slice(0, 8);

        if (castMembers.length > 0) {
          // Crear un contenedor para mostrar las fotos y nombres de los actores
          const castContainer = document.createElement('div');
          castContainer.classList.add('cast-container');

          castMembers.forEach(member => {
            if (member.profile_path) { // Verificar si `profile_path` no es nulo
              // Crear un contenedor para cada actor
              const actorContainer = document.createElement('div');
              actorContainer.classList.add('actor-container');

              // Crear un elemento de imagen para mostrar la foto del actor
              const actorImage = document.createElement('img');
              actorImage.src = `https://image.tmdb.org/t/p/w200${member.profile_path}`; // Ajusta el tamaño de la imagen según tus necesidades
              actorImage.alt = member.name;
              actorContainer.appendChild(actorImage);

              // Crear un elemento de texto para mostrar el nombre del actor
              const actorName = document.createElement('p');
              actorName.textContent = member.name;
              actorContainer.appendChild(actorName);

              // Agregar el contenedor del actor al contenedor principal
              castContainer.appendChild(actorContainer);
            }
          });

          // Agregar el contenedor del reparto al elemento correspondiente en el DOM
          document.getElementById('cast').appendChild(castContainer);
        } else {
          // Mostrar un mensaje indicando que no se encontró información sobre el reparto
          const noCastMessage = document.createElement('p');
          noCastMessage.textContent = 'No se encontró información sobre el reparto.';
          noCastMessage.classList.add('no-cast-message'); // Agrega la clase al elemento
          document.getElementById('cast').appendChild(noCastMessage);
        }
      });



    // Obtengo las imágenes de la película
    const imagesUrl = `https://api.themoviedb.org/3/movie/${mediaId}/images?api_key=${apiKey}`;
    fetch(imagesUrl)
      .then(response => response.json())
      .then(imagesData => {
        // Recorro las primeras 3 imágenes y mostrar su URL
        const images = imagesData.backdrops.slice(0, 3);

        if (images.length > 0) {
          const imageUrls = images.map(image => `https://image.tmdb.org/t/p/w500${image.file_path}`);
          imageUrls.forEach(url => {
            const imageElement = document.createElement('img');
            imageElement.src = url;
            document.getElementById('images').appendChild(imageElement);
          });
        } else {
          // Muestro un mensaje indicando que no se encontraron imágenes
          const noImagesMessage = document.createElement('p');
          noImagesMessage.textContent = 'No se encontraron imágenes.';
          noImagesMessage.classList.add('no-images-message'); // 
          document.getElementById('images').appendChild(noImagesMessage);
        }
      });


    // Obtengo el tráiler de la película en inglés con subtítulos en español
    // Obtengo las plataformas de transmisión para la película en Argentina y mostrarlas
    getStreamingPlatformsInArgentina('movie', mediaId, apiKey)
      .then(platforms => {
        if (platforms && platforms.AR) {
          const streamingPlatforms = platforms.AR.flatrate;
          if (streamingPlatforms && streamingPlatforms.length > 0) {
            const platformNames = streamingPlatforms.map(platform => platform.provider_name);
            document.getElementById('platforms').textContent = `Plataformas de transmisión: ${platformNames.join(', ')}`;
          } else {
            // Muestro un mensaje indicando que no hay datos disponibles
            document.getElementById('platforms').textContent = 'Información de plataformas no disponible en Argentina en este momento';
          }
        } else {
          // Muestro un mensaje indicando que no hay datos disponibles
          document.getElementById('platforms').textContent = 'Información de plataformas no disponible en Argentina en este momento';
        }
      })
      .catch(error => {
        // Manejo de errores en caso de que la solicitud falle
        console.error('Error:', error);
        // Muestro un mensaje indicando que no hay datos disponibles
        document.getElementById('platforms').textContent = 'Información de plataformas no disponible en Argentina en este momento';
      });
  })
  .catch(error => {
    // Manejo de errores en caso de que la solicitud falle
    console.error('Error:', error);
    document.querySelector(".detail-hero h1").textContent = "Ficha no disponible";
    document.querySelector(".detail-trailer").textContent = "Volvé a intentar en unos minutos.";
  });


