export default defineNitroPlugin((nitroApp) => {
  nitroApp.hooks.hook('render:response', (response, { event }) => {
    if (response.headers) {
      delete response.headers['x-powered-by']
      delete response.headers['X-Powered-By']

      const robots =
        getResponseHeader(event, 'x-robots-tag') ??
        getResponseHeader(event, 'X-Robots-Tag')
      if (robots) {
        response.headers['X-Robots-Tag'] = robots
      }
    }
    event.node.res.removeHeader('x-powered-by')
  })
})